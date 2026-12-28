# Учебный рефакторинг JobPilot

[План ревью](REVIEW_PLAN.md) фиксирует исходное поведение, открытые решения и проверки для каждого этапа.

Предложение для обсуждения. Исходная точка — JobPilot `develop` на `f3209d9`. Ниже новые классы и маршруты описывают план. Текущее устройство проекта зафиксировано в [ARCHITECTURE.md](ARCHITECTURE.md).

**Главный учебный пример — создание вакансии.** На одной форме можно пройти весь путь от HTTP-запроса до записи в БД. Начать проще со скачивания резюме, где уже есть обычный GET-запрос. Затем вынести поиск из Livewire и отдельно разобрать очередь на замене PDF. Остальные страницы могут продолжать работать на Livewire 4.

## Что именно делает Smartbook

Изучен [smartbook-final на 8ffb29a](https://github.com/FenixITD/smartbook-final/tree/8ffb29a53b7dda9a665f9a523bd237763ed96987). В его composer.json указан Laravel ^12.0, у нас ^13.17. Для этих упражнений достаточно текущих зависимостей JobPilot.

| Пример в Smartbook | Как он работает | Где применить в JobPilot |
| --- | --- | --- |
| [CreateBookController](https://github.com/FenixITD/smartbook-final/blob/8ffb29a/app/Http/Controllers/Web/Books/CreateBookController.php) | `create()` получает справочники и возвращает Blade. `store()` передаёт результат `BookWebDataRequest::toDto()` и отдельно ID жанров в сервис, затем делает redirect. | Создание вакансии и список доступных компаний |
| [CreateBookService](https://github.com/FenixITD/smartbook-final/blob/8ffb29a/app/Services/Book/CreateBookService.php) | В одной транзакции вызывает `create()` и `syncBookGenres()`. Зависит от интерфейсов репозитория и менеджера транзакций. | Создание черновика для доступной компании. Для транзакции достаточно `DB::transaction()`. |
| [AppServiceProvider](https://github.com/FenixITD/smartbook-final/blob/8ffb29a/app/Providers/AppServiceProvider.php) | Связывает `BookRepositoryInterface` с реализацией Eloquent. В проекте есть отдельные DTO для фильтров и ответов, Web- и API-контроллеры. | Один интерфейс для вакансий. DTO фильтров полезен сразу, формат ответа API можно определить позже. |
| [ReviewObserver](https://github.com/FenixITD/smartbook-final/blob/8ffb29a/app/Observers/ReviewObserver.php) и [SendEntityNotificationJob](https://github.com/FenixITD/smartbook-final/blob/8ffb29a/app/Jobs/SendEntityNotificationJob.php) | При создании отзыва Observer отправляет задачу в `notifications`, а рейтинг пересчитывает сам. Worker отправляет письмо, у задачи 3 попытки и таймаут 30 секунд. | Разделить сохранение нового PDF и фоновую очистку старого. |

В Smartbook есть и другой путь для писем — `OrderObserver → OrderCreatedEvent → SendOrderCreatedEmailListener`. В JobPilot уже семь уведомлений с `ShouldQueue`. Например, `JobApplicationSubmitted` вызывает `afterCommit()`. Если обернуть отправку этого уведомления в ещё одну Job, появятся два этапа очереди для одного действия.

## 1. Первый контроллер — скачивание резюме

В [routes/web.php](../routes/web.php) замыкание одновременно проверяет права, ищет файл и отдаёт ответ. Перенести его в два места.

1. В `app/Policies/UserPolicy.php` добавить `downloadResume(User $viewer, User $candidate): Response`. Разрешить сотруднику с ролью `employee` собственный файл. Работодателю разрешить доступ только при наличии у кандидата `jobApplications()->visible()` на вакансию компании этого работодателя. Сохранить `whereHas('job.company', …)`. Для остальных вернуть `Response::denyAsNotFound()`.
2. В `DownloadResumeController::__invoke()` после `Gate::authorize('downloadResume', $user)` открыть путь из БД через `Storage::disk('local')->readStream()`. При пустом пути или отсутствии ресурса вернуть 404. С этапа 7.7.2 размер определяет `fstat()`, а callback `streamDownload()` передаёт уже открытый поток как `resume.pdf` и закрывает его в `finally`.
3. Внутри существующей группы `auth` и `verified` заменить замыкание на `Route::get('resumes/{user}', DownloadResumeController::class)->name('resumes.download');`. Параметр `$user` соответствует `{user}`, поэтому Laravel сам загрузит модель.

**Проверка.** Запустить `php artisan test --filter=CandidateProfileTest`. Дополнить покрытие для скрытого отклика и отсутствующего файла. Чужой пользователь и владелец отсутствующего файла должны получать одинаковый HTTP 404. Обычный отказ Gate с HTTP 403 изменил бы текущее поведение.

## 2. Полный цикл — создание вакансии

Создание вакансии перенесено в два этапа. Сначала запись выделена в сервис, затем [Blade-форма](../resources/views/jobs/create.blade.php) и [CreateJobController](../app/Http/Controllers/Web/Jobs/CreateJobController.php) заменили страницу Livewire. Редактирование продолжает использовать Livewire.

### 2.1. Сначала вынести запись, сохранив Livewire

| Предлагаемый файл в app/ | Ответственность |
| --- | --- |
| `Dto/Job/CreateJobDto.php` | `final readonly` объект. Метод `fromValidated(array $data)` явно выбирает поля и приводит типы. |
| `Repositories/Interfaces/JobRepositoryInterface.php` | Определяет доступные операции, например `createDraft(Company $company, CreateJobDto $data): Job`. |
| `Repositories/Eloquent/JobRepository.php` | Реализует запись через `$company->jobs()->create(...)`. Явно задаёт `JobStatus::Draft`. |
| `Services/Job/CreateJobService.php` | `execute(User $actor, CreateJobDto $data): Job` проверяет право создания и доступность компании, вызывает репозиторий. |

В `AppServiceProvider::register()` добавить привязку. Контейнер Laravel по типу аргумента конструктора поймёт, какой объект передать сервису.

```php
$this->app->bind(JobRepositoryInterface::class, JobRepository::class);
```

DTO содержит `int $companyId`, строки `title` и `description`, nullable-строку `location`, enum `EmploymentType` и `WorkplaceType`, nullable-числа `salaryMin`, `salaryMax` и nullable-строку `currency`. При приведении типов сохранить разницу между нулём и null. Флаг `salary_not_specified` нужен для нормализации формы. Поля владельца и статуса клиент не задаёт.

Сервис получает `JobRepositoryInterface $jobs` через конструктор. В транзакции он сначала блокирует строку пользователя и проверяет актуальные права, затем блокирует выбранную компанию до окончания записи.

```php
public function execute(User $actor, CreateJobDto $data): Job
{
    return DB::transaction(function () use ($actor, $data): Job {
        $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);

        Gate::forUser($lockedActor)->authorize('create', Job::class);

        $company = $lockedActor->companies()
            ->whereNull('blocked_at')
            ->lockForUpdate()
            ->findOrFail($data->companyId);

        return $this->jobs->createDraft($company, $data);
    });
}
```

В Livewire доступ к странице проверяется в `mount()`. В `save(CreateJobService $service)` после валидации передать сервису текущего пользователя и DTO, затем выполнить redirect. Авторизация записи выполняется только в сервисе. Прогнать `JobCreationTest` до замены интерфейса. Отдельно вызвать сервис с DTO чужой или уже заблокированной компании и проверить отсутствие записи. Блокировки проверить на PostgreSQL двумя соединениями.

### 2.2. Затем перейти на обычную Blade-форму

Внутри текущей группы работодателя заменить только маршрут создания. Сохранить `jobs/create` выше `jobs/{job}`.

```php
Route::get('jobs/create', [CreateJobController::class, 'create'])->name('jobs.create');
Route::post('jobs', [CreateJobController::class, 'store'])->name('jobs.store');
```

- `Http/Controllers/Web/Jobs/CreateJobController::create()` проверяет `JobPolicy::create` и передаёт в `view('jobs.create')` компании текущего пользователя без `blocked_at`, отсортированные по имени.
- `Http/Requests/Job/StoreJobRequest` отвечает за ввод. Проверку права на запись оставить в CreateJobService. В `prepareForValidation()` учесть, что HTML отправляет строки и пропускает снятый checkbox. Задать отсутствующему флагу false, преобразовать допустимые 0/1 в bool до [JobListingValidation::normalize()](../app/Validation/JobListingValidation.php). Сохранить `rules($this->user()->id)` и `messages()` этого класса. В `toDto()` использовать только `validated()`.
- В `resources/views/jobs/create.blade.php` сохранить оформление Flux. Заменить `wire:submit` и `wire:model` на `method="POST"`, `action="{{ route('jobs.store') }}"`, `@csrf`, `name`, `old()` и ошибки полей. Проверить переключатель зарплаты и восстановление ввода после ошибки.
- В `store()` останутся вызов сервиса и HTTP-ответ.

```php
public function store(StoreJobRequest $request, CreateJobService $service): RedirectResponse
{
    $service->execute($request->user(), $request->toDto());

    return redirect()->route('jobs.index');
}
```

Перенести сценарии `tests/Feature/Jobs/JobCreationTest.php` с Livewire на GET и POST. Проверить доступ по ролям, чужую и заблокированную компанию, диапазон зарплат, пустую валюту при скрытой зарплате, подмену статуса, redirect и запись Draft в БД. Удалить старую страницу создания после переноса покрытия. Редактирование пока оставить на Livewire, чтобы проверить совместимость общих правил через `JobUpdateTest`.

## 3. Репозиторий для чтения — каталог Careers

В [careers/index.blade.php](../resources/views/pages/careers/index.blade.php) метод `jobs()` собирает `JobFiltersDto` и вызывает `JobRepositoryInterface::paginatePublished()`. Компонент получает репозиторий через `boot()` и управляет URL, пагинацией и закладками. Этап выполнен.

1. В `Dto/Job/JobFiltersDto::fromInput()` перенести ограничение поиска и локации до 100 символов, затем trim, а также `tryFrom()` для двух enum. Неизвестный тип по-прежнему означает отсутствие фильтра. Покрыть преобразование Unit-тестом.
2. Добавить в тот же контракт `paginatePublished(JobFiltersDto $filters): LengthAwarePaginator`. В реализации сохранить `available()`, статус Published, `with('company')`, группировку OR по заголовку, описанию и компании, отдельный AND по локации и типам. Перенести `likePattern()` с экранированием !, % и _. Сохранить параметры SQL, `latest()->orderByDesc('id')->paginate(20)`. Проверить, что совпадение по названию компании не открывает черновики.
3. Внедрить контракт в `boot()` компонента и сохранить в protected-свойстве. В `#[Computed] jobs()` собрать DTO и запросить страницу. Оставить компоненту URL-параметр `q`, сброс страницы, очистку фильтров и `savedJobIds()` для текущего пользователя. Отдельный сервис поиска понадобится при появлении нескольких источников данных или дополнительных правил.

**Проверка.** Прогнать `CareerFiltersTest`, `CareerIndexTest`, `CareerIndexPaginationTest`, `SavedJobsTest`. Добавить недостающие случаи для спецсимволов, одинакового времени публикаций и перехода со второй страницы на первую при смене фильтра.

## 4. Собственная Job — удаление предыдущей версии PDF

На шаге 4.1 [candidate-profile.blade.php](../resources/views/pages/candidate-profile.blade.php) передаёт замену и явное удаление в [ReplaceResumeService](../app/Services/Resume/ReplaceResumeService.php). При замене прежний PDF хранится до выполнения Job. Явное удаление остаётся синхронным, удаление аккаунта обрабатывает [User](../app/Models/User.php).

1. Выполнено. Сервис регистрирует очистку при откате через `DB::afterRollBack()`, записывает новый файл на `local` под уникальным именем и проверяет результат записи. Затем под `lockForUpdate()` читает актуальный путь и обновляет профиль. Явное удаление использует ту же блокировку. Сохранение текста без загрузки не меняет путь.
2. Сервис регистрирует отправку через `DB::afterCommit()`. При откате задача не отправляется, новый файл очищается отдельно.
3. [DeleteReplacedResumeJob](../app/Jobs/DeleteReplacedResumeJob.php) реализует `ShouldQueue` и передаёт старый путь в `ResumeFile::deleteIfUnused()`. Допустимы только PDF непосредственно в `resumes/`. Используемые и отсутствующие файлы пропускаются. Если после ошибки удаления файл остался, исключение позволяет worker повторить попытку. Лимит — три попытки, задержки 10 и 60 секунд, timeout 30 секунд.
4. Использовать стандартную очередь, которую слушает worker из `compose.yaml`. Для отдельной очереди потребуется изменить список очередей worker. При сбое постановки после commit новый PDF остаётся действующим. Для старого файла предусмотреть журнал ошибки без содержимого резюме и повторную очистку после сверки с БД.

**Шаг 4.4 выполнен.** В callback `DB::afterCommit()` сервис вызывает `Bus::dispatch()`. При исключении он пишет warning и однократно вызывает `ResumeFile::deleteIfUnused()`. Если очистка тоже завершается исключением, в журнал попадает error. Для ручной сверки сравнить `path_sha256` с SHA-256 относительных путей вида `resumes/имя.pdf`, затем повторно проверить ссылки через `ResumeFile::deleteIfUnused()`. Завершение процесса между commit и callback остаётся риском.

**Шаги 4.5–4.6.** Оба вызова журнала в fallback защищены через `rescue(..., report: false)`. При недоступном журнале диагностическая запись может отсутствовать. При удалении аккаунта [DeleteAccount](../app/Actions/Account/DeleteAccount.php) использует ту же блокировку пользователя, что и замена PDF. Удаление файла отложено до commit, чтобы rollback сохранял и профиль, и резюме.

**Проверка.** `ReplaceResumeServiceTest` проверяет постановку через `Queue::fake()`, `DeleteReplacedResumeJobTest` проверяет обработчик, а `ResumeQueueTest` проверяет таблицу `jobs` при commit и rollback на отдельной SQLite-базе. [Ручная проверка worker](STATUS.md) подтвердила накопление задач, интервалы повторов, переход в failed_jobs и восстановление через queue:retry по UUID.

## 5. Events и Listeners — удаление вакансии модератором

Лучший первый пример — [ReviewJobReport](../app/Actions/JobReport/ReviewJobReport.php). Когда администратор удаляет вакансию, у одного решения есть две аудитории. Работодатель получает одно уведомление, а авторы всех открытых жалоб получают результат по каждой жалобе. Внутри транзакции оба уведомления инициируют слушатели `JobListingRemovedByModerator`.

| Механизм | Что означает | Пример |
| --- | --- | --- |
| Event | Что уже произошло | Модератор удалил вакансию |
| Listener | Кто и как реагирует на факт | Сообщить работодателю или авторам жалоб |
| Job | Какую работу должен выполнить worker | Удалить заменённый PDF из раздела 4 |

### Как разделить ReviewJobReport

1. Оставить в Action проверку администратора, транзакцию, блокировки, проверку `pending`, обновление всех открытых жалоб и удаление вакансии. Отклонение одной жалобы остаётся отдельной веткой без события удаления.
2. Перед удалением собрать снимок данных для `app/Events/JobListingRemovedByModerator.php` — ID и название вакансии, ID владельца компании, причина решения и список записей `reportId, userId, jobTitle` из обработанных жалоб. Название в жалобе может отличаться от текущего. После удаления нельзя рассчитывать на повторную загрузку вакансии.
3. Вызвать `event($event)` один раз после `$job->delete()` внутри транзакции. С этапа 7.6.2 событие синхронное. Исключение из слушателя должно дойти до `DB::transaction()`.
4. В `app/Listeners/NotifyEmployerOfJobRemoval.php` определить `handle(JobListingRemovedByModerator $event): void`. Найти получателя по ID и вызвать существующее уведомление `JobRemovedByModerator` один раз.
5. В `app/Listeners/NotifyReportersOfJobRemoval.php` принять то же событие. Одним запросом загрузить пользователей, индексировать по ID и пройти по снимкам жалоб. Для каждой отправить `JobReportReviewed` со статусом `removed`. Пропустить удалённого пользователя. Проверить через `php artisan event:list`, что каждый слушатель зарегистрирован один раз.

Оба слушателя вызывают `notifyNow($notification, ['database'])`. Внутренние уведомления записываются на том же подключении до commit. Не добавлять сюда необратимые внешние действия. Для них нужна отдельная обработка после commit.

**Проверка в [JobReportsTest](../tests/Feature/Careers/JobReportsTest.php).** С `Event::fake([JobListingRemovedByModerator::class])` проверить одно событие на две открытые жалобы и отсутствие события при отказе в доступе, отклонении жалобы и повторном решении. Отдельно с настоящими слушателями и `Notification::fake()` проверить одно уведомление владельцу и по одному на каждую обработанную жалобу. Уже закрытые жалобы не участвуют. При внешнем rollback проверяем исчезновение записей notifications. [JobRemovalTransactionTest](../tests/Feature/Careers/JobRemovalTransactionTest.php) проверяет отказ второго INSERT и повтор решения.

### Где связать Event → Listener → Job

Для практики всей цепочки можно расширить раздел 4. При успешной замене файла сервис публикует `ResumeReplaced` после commit. Синхронный `ScheduleReplacedResumeDeletion` получает старый путь и вызывает `DeleteReplacedResumeJob::dispatch($event->oldPath)`. Убрать прямой dispatch из сервиса, чтобы не создавать две задачи. При первой загрузке PDF события замены нет. Покрыть цепочку тестом с настоящим слушателем и `Queue::fake()`, проверить одну задачу с прежним путём. Для единственной реакции прямой dispatch из раздела 4 проще.

Ещё один кандидат — [UpdateJobApplicationStatus](../app/Actions/JobApplication/UpdateJobApplicationStatus.php). Если потребуется история переходов, событие `ApplicationStatusTransitioned` может передавать ID отклика, исполнителя, прежний и новый статусы. Обязательную историю сохранять в транзакции вместе со статусом. Для уведомления использовать снимок нового статуса, иначе при быстрых переходах InReview → Interview → Offer все сообщения могут показать Offer. Пока реакция одна, можно оставить существующее уведомление.

## 6. Что оставить и как принимать изменения

- [SubmitJobApplication](../app/Actions/JobApplication/SubmitJobApplication.php) уже выполняет работу прикладного сервиса. Внутри транзакции загружает вакансию с блокировкой, проверяет Policy и дубликат, создаёт отклик и уведомляет работодателя. Сохранить один класс на операцию. Если для сдачи требуется каталог Services, перенести этот класс с обновлением вызовов и тестов, без дополнительного класса-посредника.
- Оставить связи и повторно используемые scopes в моделях, правила доступа в Policies, аутентификацию в Fortify. Для первого модуля достаточно одного контракта репозитория. Общий CRUD-репозиторий, Elasticsearch и ClickHouse не нужны для перечисленных сценариев.
- Принимать каждый раздел отдельно. Для PHP запускать профильные тесты, перед объединением — `composer ci:check`. Для изменений Blade дополнительно выполнить `npm run build` и проверить через Playwright на телефоне и десктопе форму, ошибки, каталог и скачивание. После реализации обновить описание фактической архитектуры и [план](../plan/ROADMAP.md).
