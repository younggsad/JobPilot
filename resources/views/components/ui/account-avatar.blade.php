@props(['user', 'size' => 'sm'])

<flux:avatar :icon="$user->isEmployer() ? 'building-office' : 'user'" :size="$size" class="jp-account-avatar" />
