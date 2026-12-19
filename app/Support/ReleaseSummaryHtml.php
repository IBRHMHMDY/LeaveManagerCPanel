<?php

// app/Support/ReleaseSummaryHtml.php
declare(strict_types=1);

namespace App\Support;

use App\Data\ReleasePreflightData;
use App\Data\RollbackPreviewData;
use Illuminate\Support\HtmlString;

final class ReleaseSummaryHtml
{
    private const ROW = 'display:flex;justify-content:space-between;'
        .'gap:12px;padding:4px 0;'
        .'border-bottom:1px solid rgba(0,0,0,.08);font-size:13px;';

    private const KEY = 'opacity:.65;';

    private const VAL = 'font-weight:600;text-align:left;';

    public static function publish(
        ReleasePreflightData $data,
    ): HtmlString {
        $html = self::rows([
            'Version' => e($data->version),
            'Policy' => e($data->policy),
            'Published now' => e($data->publishedVersion ?? 'none'),
            'Minimum after publish' => e($data->effectiveMin ?? 'none'),
            'Devices below this version right now' => e((string) $data->devicesBelow)
            .' of '.e((string) $data->devicesTotal),
            'Maintenance mode' => $data->maintenanceOn ? 'On' : 'Off',
        ]);
        $html .= self::note(
            'The device number is a live count from the devices '
            .'table at the moment this dialog opened. It is not a '
            .'promise about who will update.'
        );

        return new HtmlString($html.self::errors($data->errors));
    }

    public static function rollback(
        RollbackPreviewData $data,
    ): HtmlString {
        $html = self::rows([
            'Withdraw' => e($data->fromVersion),
            'Restore' => e($data->toVersion ?? 'none'),
            'Minimum after rollback' => e($data->restoredMin ?? 'none'),
            'Maintenance mode' => $data->maintenanceOn
            ? 'On, left alone' : 'Off, left alone',
        ]);
        $html .= self::warn(
            'A rollback restores the flags, not the app. Anyone who '
            .'already updated to '.e($data->fromVersion)
            .' stays on it. To reach those devices, halt the rollout '
            .'in Play Console or ship a new version.'
        );
        if ($data->allowed() && ! $data->minWasRecorded) {
            $html .= self::note(
                'This release was published before Phase 2, so no '
                .'minimum was recorded with it. The minimum is '
                .'clamped to the restored version.'
            );
        }
        if ($data->blockedReason !== null) {
            $html .= self::warn(e($data->blockedReason));
        }

        return new HtmlString($html);
    }

    /** @param array<string, string> $rows */
    private static function rows(array $rows): string
    {
        $html = '<div>';
        foreach ($rows as $label => $value) {
            $html .= '<div style="'.self::ROW.'">'
            .'<span style="'.self::KEY.'">'.e($label)
            .'</span>'
            .'<span style="'.self::VAL.'">'.$value
            .'</span></div>';
        }

        return $html.'</div>';
    }

    private static function note(string $text): string
    {
        return '<p style="font-size:12px;opacity:.7;margin:8px 0 0">'
.e($text).'</p>';
    }

    private static function warn(string $html): string
    {
        return '<div style="margin-top:10px;padding:8px 10px;'
        .'border-right:3px solid #B4341F;background:#FDF1EE;'
        .'font-size:12px;line-height:1.6">'.$html.'</div>';
    }

    /** @param list<string> $errors */
    private static function errors(array $errors): string
    {
        if ($errors === []) {
            return '';
        }
        $html = '<div style="margin-top:10px;padding:8px 10px;'
        .'border-right:3px solid #B4341F;background:#FDF1EE;'
        .'font-size:12px;line-height:1.6">'
        .'<strong>Fix these first:</strong>'
        .'<ul style="margin:4px 0 0;padding-inline-start:18px">';
        foreach ($errors as $error) {
            $html .= '<li>'.e($error).'</li>';
        }

        return $html.'</ul></div>';
    }
}
