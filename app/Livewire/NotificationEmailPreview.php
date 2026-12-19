<?php

namespace App\Livewire;

use App\Models\NotificationDispatch;
use Livewire\Component;

class NotificationEmailPreview extends Component
{
    public NotificationDispatch $record;

    public string $mode = 'desktop';

    public function setMode(string $mode): void
    {
        $this->mode = in_array($mode, ['desktop', 'mobile'], true) ? $mode : 'desktop';
    }

    public function render()
    {
        $html = (string) $this->record->rendered_html;

        // Desktop: keep the real email layout (620px card centered) — as in a mail client.
        // Mobile: compress tables/images to the phone frame width.
        $previewCss = $this->mode === 'mobile'
            ? '<style id="l4t-preview-fit">'
                .'html,body{max-width:100%!important;overflow-x:hidden!important;}'
                .'body{margin:0!important;}'
                .'table{max-width:100%!important;}'
                .'img{max-width:100%!important;height:auto!important;}'
                .'</style>'
            : '<style id="l4t-preview-fit">'
                .'html,body{overflow-x:hidden!important;}'
                .'body{margin:0!important;}'
                .'</style>';

        if (stripos($html, '</head>') !== false) {
            $html = preg_replace('/<\/head>/i', $previewCss.'</head>', $html, 1) ?? ($previewCss.$html);
        } else {
            $html = $previewCss.$html;
        }

        return view('livewire.notification-email-preview', [
            'srcdoc' => htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            'isMobile' => $this->mode === 'mobile',
        ]);
    }
}
