<?php

namespace Mova\Console;

class ArgvParser
{
    /**
     * Parse raw $argv array into an Input object.
     */
    public static function parse(array $argv): Input
    {
        $arguments = [];
        $options = [];

        $i = 0;
        $count = count($argv);

        while ($i < $count) {
            $token = $argv[$i];

            // Long option with = (--port=8000)
            if (str_starts_with($token, '--') && str_contains($token, '=')) {
                [$key, $value] = explode('=', substr($token, 2), 2);
                $options[$key] = $value;
                $i++;
                continue;
            }

            // Long option (--port 8000)
            if (str_starts_with($token, '--')) {
                $key = substr($token, 2);

                // Check whether the next argument is a value
                if ($i + 1 < $count && !str_starts_with($argv[$i + 1], '-')) {
                    $options[$key] = $argv[$i + 1];
                    $i += 2;
                } else {
                    $options[$key] = true; // Flag
                    $i++;
                }
                continue;
            }

            // Combined short options (-mcsr)
            if (str_starts_with($token, '-') && strlen($token) > 1 && !str_starts_with($token, '--')) {
                $flags = substr($token, 1);

                // Check whether the last short flag takes a value
                if (strlen($flags) > 1 && $i + 1 < $count && !str_starts_with($argv[$i + 1], '-')) {
                    $lastFlag = substr($flags, -1);
                    $groupFlags = substr($flags, 0, -1);

                    // Flags before the last: boolean true
                    foreach (str_split($groupFlags) as $f) {
                        $options[$f] = true;
                    }

                    // Last flag: take the value
                    $options[$lastFlag] = $argv[$i + 1];
                    $i += 2;
                } else {
                    // All flags boolean
                    foreach (str_split($flags) as $f) {
                        $options[$f] = true;
                    }
                    $i++;
                }
                continue;
            }

            // Regular argument
            $arguments[] = $token;
            $i++;
        }

        return new Input($arguments, $options);
    }
}