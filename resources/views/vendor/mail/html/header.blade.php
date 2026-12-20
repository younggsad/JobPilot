@props(['url'])
<tr>
    <td class="header">
        <a href="{{ $url }}" style="display: inline-block">
            <span
                style="
                    display: inline-block;
                    padding: 8px 11px;
                    border-radius: 12px;
                    background-color: #1769e8;
                    color: #ffffff;
                    font-size: 14px;
                    letter-spacing: 1px;
                "
            >JP</span>
            <span style="margin-left: 8px; vertical-align: middle">{{ config('app.name', 'JobPilot') }}</span>
        </a>
    </td>
</tr>
