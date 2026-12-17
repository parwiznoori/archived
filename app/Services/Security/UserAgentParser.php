<?php

namespace App\Services\Security;

class UserAgentParser
{
    public static function parse(?string $userAgent): array
    {
        $ua = trim((string) $userAgent);

        if ($ua === '') {
            return [
                'browser' => 'Unknown',
                'browser_version' => null,
                'operating_system' => 'Unknown',
                'device' => 'Unknown',
            ];
        }

        [$browser, $browserVersion] = self::detectBrowser($ua);
        [$os, $device] = self::detectOsAndDevice($ua);

        return [
            'browser' => $browser,
            'browser_version' => $browserVersion,
            'operating_system' => $os,
            'device' => $device,
        ];
    }

    private static function detectBrowser(string $ua): array
    {
        $patterns = [
            'Edge' => '/Edg(?:e|A|iOS)?\/([\d.]+)/i',
            'Opera' => '/OPR\/([\d.]+)/i',
            'Opera' => '/Opera[\/ ]([\d.]+)/i',
            'Firefox' => '/Firefox\/([\d.]+)/i',
            'Chrome' => '/Chrome\/([\d.]+)/i',
            'Safari' => '/Version\/([\d.]+).*Safari/i',
            'Internet Explorer' => '/(?:MSIE |rv:)([\d.]+).*Trident/i',
        ];

        foreach ($patterns as $name => $pattern) {
            if (preg_match($pattern, $ua, $matches)) {
                return [$name, $matches[1] ?? null];
            }
        }

        if (preg_match('/Safari\//i', $ua)) {
            return ['Safari', null];
        }

        if (preg_match('/Googlebot|bingbot|YandexBot|DuckDuckBot|curl|wget/i', $ua)) {
            return ['Bot', null];
        }

        return ['Unknown', null];
    }

    private static function detectOsAndDevice(string $ua): array
    {
        if (preg_match('/Windows NT 10\.0/i', $ua)) {
            $os = 'Windows 10/11';
        } elseif (preg_match('/Windows NT 6\.3/i', $ua)) {
            $os = 'Windows 8.1';
        } elseif (preg_match('/Windows NT 6\.1/i', $ua)) {
            $os = 'Windows 7';
        } elseif (preg_match('/Windows/i', $ua)) {
            $os = 'Windows';
        } elseif (preg_match('/Android ([\d.]+)/i', $ua, $m)) {
            $os = 'Android '.$m[1];
        } elseif (preg_match('/iPhone OS ([\d_]+)/i', $ua, $m)) {
            $os = 'iOS '.str_replace('_', '.', $m[1]);
        } elseif (preg_match('/iPad.*OS ([\d_]+)/i', $ua, $m)) {
            $os = 'iPadOS '.str_replace('_', '.', $m[1]);
        } elseif (preg_match('/Mac OS X ([\d_.]+)/i', $ua, $m)) {
            $os = 'macOS '.str_replace('_', '.', $m[1]);
        } elseif (preg_match('/Ubuntu/i', $ua)) {
            $os = 'Ubuntu';
        } elseif (preg_match('/Linux/i', $ua)) {
            $os = 'Linux';
        } else {
            $os = 'Unknown';
        }

        if (preg_match('/bot|crawler|spider|slurp|curl|wget/i', $ua)) {
            $device = 'Bot';
        } elseif (preg_match('/iPad|Tablet/i', $ua)) {
            $device = 'Tablet';
        } elseif (preg_match('/Mobile|Android|iPhone|iPod/i', $ua)) {
            $device = 'Mobile';
        } else {
            $device = 'Desktop';
        }

        return [$os, $device];
    }
}
