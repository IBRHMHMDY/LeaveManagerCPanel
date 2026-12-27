<?php

// app/Support/ReleaseNotificationPreview.php
declare(strict_types=1);

namespace App\Support;

use App\Actions\Notifications\SendReleaseNotificationAction;
use Illuminate\Support\HtmlString;

final class ReleaseNotificationPreview
{
    private const LINE = 'font-size:13px;padding:3px 0;';

    private const CARD = 'border:1px solid rgba(0,0,0,.14);'
        .'border-radius:14px;padding:12px 14px;background:#fff;'
        .'max-width:420px;';

    public static function audience(
        string $audience,
        string $releaseVersion,
        ?string $osType,
        ?string $exactVersion,
    ): HtmlString {
        $os = trim((string) $osType);
        if ($audience === SendReleaseNotificationAction::AUDIENCE_EVERYONE) {
            return new HtmlString(
                self::line('Every device, through the all_devices topic.')
                .self::note(
                    'There is no per-device list here, so there is no '
                    .'count to show. Every device subscribed to the topic '
                    .'gets it.'
                )
            );
        }
        if ($audience === SendReleaseNotificationAction::AUDIENCE_EXACT) {
            $version = trim((string) $exactVersion);
            if ($version === '') {
                return new HtmlString(self::warn('Type the exact version first.'));
            }
            $counts = NotificationAudience::estimate($os, $version);
            $html = self::line(
                'Devices on exactly '.e($version).': '
                .self::bold($counts['total']).' right now'
            )
            .self::line(
                'Active in the last '.NotificationAudience::ACTIVE_DAYS
                .' days: '.self::bold($counts['active'])
            );

            return new HtmlString($html.self::note(self::estimateNote()));
        }
        $counts = NotificationAudience::estimate($os, null, $releaseVersion);
        $html = self::line(
            'Devices on a version older than '.e($releaseVersion).': '
            .self::bold($counts['total']).' right now'
        )
        .self::line(
            'Active in the last '.NotificationAudience::ACTIVE_DAYS
            .' days: '.self::bold($counts['active'])
        );
        if ($counts['unknown'] > 0) {
            $html .= self::line(
                self::bold($counts['unknown'])
                .' device(s) have no version recorded. They are not '
                .'included: an unknown version is not an old one.'
            );
        }

        return new HtmlString($html.self::note(self::estimateNote()));
    }

    public static function message(string $title, string $body): HtmlString
    {
        $title = trim($title);
        $body = trim($body);
        if ($title === '' && $body === '') {
            return new HtmlString(self::note(
                'Start typing and the message shows here the way the '
                .'phone shows it.'
            ));
        }
        $html = '<div style="'.self::CARD.'" dir="auto">'
        .'<div style="font-size:11px;opacity:.55;margin-bottom:6px">'
        .'Leave Manager</div>'
        .'<div style="font-weight:700;margin-bottom:4px" dir="auto">'
        .($title === '' ? '<span style="opacity:.4">no title</span>' : e($title))
        .'</div>'
        .'<div style="opacity:.85;line-height:1.6" dir="auto">'
        .($body === '' ? '<span style="opacity:.4">no body</span>' : nl2br(e($body)))
        .'</div></div>';

        return new HtmlString($html);
    }

    private static function estimateNote(): string
    {
        return 'This is a live count from the devices table at the moment '
        .'this dialog opened. It is not a promise: a device can sync in or '
        .'out before the send. The audience is worked out again when the '
        .'notification is sent, and the number recorded after the send is '
        .'the one to trust.';
    }

    private static function line(string $html): string
    {
        return '<div style="'.self::LINE.'">'.$html.'</div>';
    }

    private static function bold(int $value): string
    {
        return '<strong>'.(string) $value.'</strong>';
    }

    private static function note(string $text): string
    {
        return '<p style="font-size:12px;opacity:.7;margin:8px 0 0">'
        .e($text).'</p>';
    }

    private static function warn(string $text): string
    {
        return '<div style="margin-top:6px;padding:8px 10px;'
        .'border-right:3px solid #B4341F;background:#FDF1EE;'
        .'font-size:12px;line-height:1.6">'.e($text).'</div>';
    }
}
