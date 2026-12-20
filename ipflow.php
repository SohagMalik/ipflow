<?php
/** Sohag Malik **
 *
 * ##############      ____     ___    _   _      _       ____
 * ##############     / ___|   / _ \  | | | |    / \     / ___|
 * $$$$$$$$$ ####     \___ \  | | | | | |_| |   / _ \   | |  _
 * $$$$$$$$$ ####      ___) | | |_| | |  _  |  / ___ \  | |_| |
 * #### $$$$ ####     |____/   \___/  |_| |_| /_/   \_\  \____|
 * #### $$$$ ####
 *
 * @project: IP Flow
 * @version: 1.0.0
 *
 * @developer: Sohag Malik - https://sohagmalik.com
 * @contact: dev@sohagmalik.com
 * @copyright: © 2026 Sohag Malik. All Rights Reserved.
 */

declare(strict_types=1);

class ipflow
{
    public int $meta_size = 500;

    public string $trie_magic = 'IPFT';
    public int $trie_version = 2;
    public int $trie_header_size = 16;

    public string $loc_magic = 'IPFL';
    public int $loc_version = 1;
    public int $loc_header_size = 8;
    public int $coord_scale = 10000000;

    public int $country_len = 2;
    public int $state_len = 64;
    public int $city_len = 64;
    public int $location_max_record = 0;

    private bool $cache = true;
    private int $window = 256;
    private int $chunk = 8388608;
    private string $shm_magic = 'IPFLOWOK';
    private int $shm_header = 24;

    private array $alpha2 = [
        'AD' => 'Andorra',
        'AE' => 'United Arab Emirates',
        'AF' => 'Afghanistan',
        'AG' => 'Antigua and Barbuda',
        'AI' => 'Anguilla',
        'AL' => 'Albania',
        'AM' => 'Armenia',
        'AO' => 'Angola',
        'AQ' => 'Antarctica',
        'AR' => 'Argentina',
        'AS' => 'American Samoa',
        'AT' => 'Austria',
        'AU' => 'Australia',
        'AW' => 'Aruba',
        'AX' => 'Åland Islands',
        'AZ' => 'Azerbaijan',
        'BA' => 'Bosnia and Herzegovina',
        'BB' => 'Barbados',
        'BD' => 'Bangladesh',
        'BE' => 'Belgium',
        'BF' => 'Burkina Faso',
        'BG' => 'Bulgaria',
        'BH' => 'Bahrain',
        'BI' => 'Burundi',
        'BJ' => 'Benin',
        'BL' => 'Saint Barthélemy',
        'BM' => 'Bermuda',
        'BN' => 'Brunei Darussalam',
        'BO' => 'Bolivia (Plurinational State of)',
        'BQ' => 'Bonaire, Sint Eustatius and Saba',
        'BR' => 'Brazil',
        'BS' => 'Bahamas',
        'BT' => 'Bhutan',
        'BV' => 'Bouvet Island',
        'BW' => 'Botswana',
        'BY' => 'Belarus',
        'BZ' => 'Belize',
        'CA' => 'Canada',
        'CC' => 'Cocos (Keeling) Islands',
        'CD' => 'Congo (the Democratic Republic of the)',
        'CF' => 'Central African Republic',
        'CG' => 'Congo',
        'CH' => 'Switzerland',
        'CI' => 'Côte d\'Ivoire',
        'CK' => 'Cook Islands',
        'CL' => 'Chile',
        'CM' => 'Cameroon',
        'CN' => 'China',
        'CO' => 'Colombia',
        'CR' => 'Costa Rica',
        'CU' => 'Cuba',
        'CV' => 'Cabo Verde',
        'CW' => 'Curaçao',
        'CX' => 'Christmas Island',
        'CY' => 'Cyprus',
        'CZ' => 'Czechia',
        'DE' => 'Germany',
        'DJ' => 'Djibouti',
        'DK' => 'Denmark',
        'DM' => 'Dominica',
        'DO' => 'Dominican Republic',
        'DZ' => 'Algeria',
        'EC' => 'Ecuador',
        'EE' => 'Estonia',
        'EG' => 'Egypt',
        'EH' => 'Western Sahara',
        'ER' => 'Eritrea',
        'ES' => 'Spain',
        'ET' => 'Ethiopia',
        'FI' => 'Finland',
        'FJ' => 'Fiji',
        'FK' => 'Falkland Islands [Malvinas]',
        'FM' => 'Micronesia (Federated States of)',
        'FO' => 'Faroe Islands',
        'FR' => 'France',
        'GA' => 'Gabon',
        'GB' => 'United Kingdom of Great Britain and Northern Ireland',
        'GD' => 'Grenada',
        'GE' => 'Georgia',
        'GF' => 'French Guiana',
        'GG' => 'Guernsey',
        'GH' => 'Ghana',
        'GI' => 'Gibraltar',
        'GL' => 'Greenland',
        'GM' => 'Gambia',
        'GN' => 'Guinea',
        'GP' => 'Guadeloupe',
        'GQ' => 'Equatorial Guinea',
        'GR' => 'Greece',
        'GS' => 'South Georgia and the South Sandwich Islands',
        'GT' => 'Guatemala',
        'GU' => 'Guam',
        'GW' => 'Guinea-Bissau',
        'GY' => 'Guyana',
        'HK' => 'Hong Kong',
        'HM' => 'Heard Island and McDonald Islands',
        'HN' => 'Honduras',
        'HR' => 'Croatia',
        'HT' => 'Haiti',
        'HU' => 'Hungary',
        'ID' => 'Indonesia',
        'IE' => 'Ireland',
        'IL' => 'Israel',
        'IM' => 'Isle of Man',
        'IN' => 'India',
        'IO' => 'British Indian Ocean Territory',
        'IQ' => 'Iraq',
        'IR' => 'Iran (Islamic Republic of)',
        'IS' => 'Iceland',
        'IT' => 'Italy',
        'JE' => 'Jersey',
        'JM' => 'Jamaica',
        'JO' => 'Jordan',
        'JP' => 'Japan',
        'KE' => 'Kenya',
        'KG' => 'Kyrgyzstan',
        'KH' => 'Cambodia',
        'KI' => 'Kiribati',
        'KM' => 'Comoros',
        'KN' => 'Saint Kitts and Nevis',
        'KP' => 'Korea (the Democratic People\'s Republic of)',
        'KR' => 'Korea (the Republic of)',
        'KW' => 'Kuwait',
        'KY' => 'Cayman Islands',
        'KZ' => 'Kazakhstan',
        'LA' => 'Lao People\'s Democratic Republic',
        'LB' => 'Lebanon',
        'LC' => 'Saint Lucia',
        'LI' => 'Liechtenstein',
        'LK' => 'Sri Lanka',
        'LR' => 'Liberia',
        'LS' => 'Lesotho',
        'LT' => 'Lithuania',
        'LU' => 'Luxembourg',
        'LV' => 'Latvia',
        'LY' => 'Libya',
        'MA' => 'Morocco',
        'MC' => 'Monaco',
        'MD' => 'Moldova (the Republic of)',
        'ME' => 'Montenegro',
        'MF' => 'Saint Martin (French part)',
        'MG' => 'Madagascar',
        'MH' => 'Marshall Islands',
        'MK' => 'North Macedonia',
        'ML' => 'Mali',
        'MM' => 'Myanmar',
        'MN' => 'Mongolia',
        'MO' => 'Macao',
        'MP' => 'Northern Mariana Islands',
        'MQ' => 'Martinique',
        'MR' => 'Mauritania',
        'MS' => 'Montserrat',
        'MT' => 'Malta',
        'MU' => 'Mauritius',
        'MV' => 'Maldives',
        'MW' => 'Malawi',
        'MX' => 'Mexico',
        'MY' => 'Malaysia',
        'MZ' => 'Mozambique',
        'NA' => 'Namibia',
        'NC' => 'New Caledonia',
        'NE' => 'Niger',
        'NF' => 'Norfolk Island',
        'NG' => 'Nigeria',
        'NI' => 'Nicaragua',
        'NL' => 'Netherlands',
        'NO' => 'Norway',
        'NP' => 'Nepal',
        'NR' => 'Nauru',
        'NU' => 'Niue',
        'NZ' => 'New Zealand',
        'OM' => 'Oman',
        'PA' => 'Panama',
        'PE' => 'Peru',
        'PF' => 'French Polynesia',
        'PG' => 'Papua New Guinea',
        'PH' => 'Philippines',
        'PK' => 'Pakistan',
        'PL' => 'Poland',
        'PM' => 'Saint Pierre and Miquelon',
        'PN' => 'Pitcairn',
        'PR' => 'Puerto Rico',
        'PS' => 'Palestine, State of',
        'PT' => 'Portugal',
        'PW' => 'Palau',
        'PY' => 'Paraguay',
        'QA' => 'Qatar',
        'RE' => 'Réunion',
        'RO' => 'Romania',
        'RS' => 'Serbia',
        'RU' => 'Russian Federation',
        'RW' => 'Rwanda',
        'SA' => 'Saudi Arabia',
        'SB' => 'Solomon Islands',
        'SC' => 'Seychelles',
        'SD' => 'Sudan',
        'SE' => 'Sweden',
        'SG' => 'Singapore',
        'SH' => 'Saint Helena, Ascension and Tristan da Cunha',
        'SI' => 'Slovenia',
        'SJ' => 'Svalbard and Jan Mayen',
        'SK' => 'Slovakia',
        'SL' => 'Sierra Leone',
        'SM' => 'San Marino',
        'SN' => 'Senegal',
        'SO' => 'Somalia',
        'SR' => 'Suriname',
        'SS' => 'South Sudan',
        'ST' => 'Sao Tome and Principe',
        'SV' => 'El Salvador',
        'SX' => 'Sint Maarten (Dutch part)',
        'SY' => 'Syrian Arab Republic',
        'SZ' => 'Eswatini',
        'TC' => 'Turks and Caicos Islands',
        'TD' => 'Chad',
        'TF' => 'French Southern Territories',
        'TG' => 'Togo',
        'TH' => 'Thailand',
        'TJ' => 'Tajikistan',
        'TK' => 'Tokelau',
        'TL' => 'Timor-Leste',
        'TM' => 'Turkmenistan',
        'TN' => 'Tunisia',
        'TO' => 'Tonga',
        'TR' => 'Türkiye',
        'TT' => 'Trinidad and Tobago',
        'TV' => 'Tuvalu',
        'TW' => 'Taiwan (Province of China)',
        'TZ' => 'Tanzania, the United Republic of',
        'UA' => 'Ukraine',
        'UG' => 'Uganda',
        'UM' => 'United States Minor Outlying Islands',
        'US' => 'United States of America',
        'UY' => 'Uruguay',
        'UZ' => 'Uzbekistan',
        'VA' => 'Holy See',
        'VC' => 'Saint Vincent and the Grenadines',
        'VE' => 'Venezuela (Bolivarian Republic of)',
        'VG' => 'Virgin Islands (British)',
        'VI' => 'Virgin Islands (U.S.)',
        'VN' => 'Viet Nam',
        'VU' => 'Vanuatu',
        'WF' => 'Wallis and Futuna',
        'WS' => 'Samoa',
        'XK' => 'Kosovo',
        'YE' => 'Yemen',
        'YT' => 'Mayotte',
        'ZA' => 'South Africa',
        'ZM' => 'Zambia',
        'ZW' => 'Zimbabwe',
        'ZZ' => 'Unknown'
    ];

    private array $minfo = [
        'range' => [
            'path' => __DIR__ . '/data/range.bin',
            'v4' => 0,
            'v6' => 0
        ],
        'location' => [
            'path' => __DIR__ . '/data/location.bin'
        ]
    ];
    private array $model = [
        'range' => [
            'bin' => null,
            'win' => '',
            'win_off' => -1
        ],
        'location' => [
            'bin' => null,
            'win' => '',
            'win_off' => -1
        ]
    ];

    public function __construct(bool $cache = true, bool $load = false)
    {
        $this->location_max_record = $this->country_len + 1 + $this->state_len + 1 + $this->city_len + 8;

        $this->cache = $cache && extension_loaded('shmop');
        if ($load) {
            $this->load_binary();
        }
    }
    public function __destruct()
    {
        foreach ($this->model as $src) {
            if (is_resource($src['bin'])) {
                fclose($src['bin']);
            }
        }
    }

    public function lookup(string $ip): null|array
    {
        $ip = $this->range($ip);
        if ($ip === null) {
            return null;
        }
        $location = $this->location($ip['id']);
        if ($location === null) {
            return null;
        }
        return [...$ip, ...$location];
    }

    public function range(string $ip): null|array
    {
        $bin = @inet_pton($ip);
        if ($bin === false) {
            return null;
        }
        $this->load_binary('range');

        if (strlen($bin) === 16) {
            if (substr($bin, 0, 12) === "\0\0\0\0\0\0\0\0\0\0\xFF\xFF") {
                $bin = substr($bin, 12);
            } elseif (substr($bin, 0, 2) === "\x20\x02") {
                $bin = substr($bin, 2, 4);
            }
        }
        return $this->search_trie($bin);
    }

    public function location(int $id): null|array
    {
        if ($id < 1) {
            return null;
        }
        $this->load_binary('location');

        $rec = $this->read('location', $this->meta_size + $this->loc_header_size + $id, $this->location_max_record);
        $n   = strlen($rec);
        $c   = $this->country_len;

        if ($n < $c + 2 + 8) {
            return null;
        }
        $sl = ord($rec[$c]);
        $p  = $c + 1 + $sl;
        if ($p >= $n) {
            return null;
        }
        $cl = ord($rec[$p]);
        $q  = $p + 1 + $cl;
        if ($q + 8 > $n) {
            return null;
        }

        $code = rtrim(substr($rec, 0, $c), "\0");
        $ll   = unpack('Nlat/Nlon', $rec, $q);
        return [
            'id' => $id,
            'alpha-2' => $code,
            'country' => $this->alpha2[$code] ?? $code,
            'state' => substr($rec, $c + 1, $sl),
            'city' => substr($rec, $p + 1, $cl),
            'latitude' => ((float) $this->s32($ll['lat'])) / $this->coord_scale,
            'longitude' => ((float) $this->s32($ll['lon'])) / $this->coord_scale,
        ];
    }

    public function metadata(string $file = 'range'): null|array
    {
        $name = strtolower($file) === 'location' ? 'location' : 'range';
        $this->load_binary($name);
        $data = json_decode(rtrim($this->read($name, 0, $this->meta_size), "\0"), true);
        return is_array($data) ? $data : null;
    }

    public function cache_mode(): bool
    {
        return $this->cache;
    }

    public function flush_cache(): void
    {
        foreach ($this->model as $key => $s) {
            $shm = $s['bin'] instanceof Shmop
                ? $s['bin']
                : (extension_loaded('shmop') ? @shmop_open((crc32("ipflow-$key") & 0x7FFFFFFF) ?: 1, 'w', 0, 0) : false);
            if ($shm instanceof Shmop) {
                @shmop_delete($shm);
            }
            if (is_resource($s['bin'])) {
                fclose($s['bin']);
            }
            $this->model[$key] = ['bin' => null, 'win' => '', 'win_off' => -1];
            unset($this->minfo[$key]['cache']);
        }
    }

    private function s32(int $v): int
    {
        return $v >= 0x80000000 ? $v - 0x100000000 : $v;
    }

    private function search_trie(string $bin): null|array
    {
        $bits = strlen($bin) * 8;
        $off  = $bits === 32 ? $this->minfo['range']['v4'] : $this->minfo['range']['v6'];
        if ($off === 0) {
            return null;
        }
        $bin .= "\0";

        $w   = $this->model['range']['win'];
        $wo  = $this->model['range']['win_off'];
        $we  = $wo + strlen($w);
        $pos = 0;
        while (true) {
            if ($off >= $wo && $off + 22 <= $we) {
                $n = substr($w, $off - $wo, 22);
            } else {
                $n  = $this->read('range', $off, 22);
                $w  = $this->model['range']['win'];
                $wo = $this->model['range']['win_off'];
                $we = $wo + strlen($w);
            }
            $have_len = strlen($n);
            if ($have_len < 3) {
                return null;
            }

            $flags = ord($n[0]);
            $vw    = (($flags >> 1) & 3) + 1;
            $skip  = $flags >> 3;
            $p     = 1;
            if ($skip === 31) {
                $skip = ord($n[1]);
                $p    = 2;
                if ($skip > 128) {
                    return null;
                }
            }
            $tail = $p + (($skip + 7) >> 3);
            $hdr  = $tail + $vw;
            if ($have_len < $hdr || $pos + $skip > $bits) {
                return null;
            }
            for ($i = 0; $i < $skip; $i++) {
                $q    = $pos + $i;
                $want = (ord($n[$p + ($i >> 3)]) >> (7 - ($i & 7))) & 1;
                $got  = (ord($bin[$q >> 3]) >> (7 - ($q & 7))) & 1;
                if ($want !== $got) {
                    return null;
                }
            }
            $pos += $skip;

            $value = 0;
            for ($k = 0; $k < $vw; $k++) {
                $value = ($value << 8) | ord($n[$tail + $k]);
            }
            if ($flags & 1) {
                return ['id' => $value, 'bin' => $bin, 'prefix' => $pos];
            }

            if ($pos >= $bits) {
                return null;
            }
            $bit = (ord($bin[$pos >> 3]) >> (7 - ($pos & 7))) & 1;
            $pos++;

            $off += $hdr;
            if ($bit) {
                $off += $value;
            }
        }
    }

    private function load_binary(null|string $key = null): void
    {
        if ($key === null) {
            foreach ($this->minfo as $k => $v) {
                $this->load_binary($k);
            }
            return;
        }
        if (isset($this->minfo[$key]['cache']) || !in_array($key, ['location', 'range'])) {
            return;
        }

        $path = $this->minfo[$key]['path'];
        if ($this->cache) {
            $shm_key = (crc32("ipflow-$key") & 0x7FFFFFFF) ?: 1;
            $hdr     = $this->shm_magic . md5($key, true);
            $shm     = @shmop_open($shm_key, 'a', 0, 0);

            if ($shm === false && ($file_size = @filesize($path)) !== false) {
                $shm = @shmop_open($shm_key, 'n', 0644, $file_size + $this->shm_header);
                if ($shm === false) {
                    usleep(50);
                    $shm = @shmop_open($shm_key, 'a', 0, 0);
                } else {
                    $fh  = @fopen($path, 'rb');
                    $off = 0;
                    while ($fh && ($chunk = fread($fh, $this->chunk)) !== false && $chunk !== '') {
                        @shmop_write($shm, $chunk, $this->shm_header + $off);
                        $off += strlen($chunk);
                    }
                    if ($fh) {
                        fclose($fh);
                    }
                    if ($off !== $file_size || !@shmop_write($shm, $hdr, 0)) {
                        @shmop_delete($shm);
                        $shm = false;
                    }
                }
            }

            if ($shm !== false && @shmop_size($shm) >= $this->shm_header && @shmop_read($shm, 0, $this->shm_header) === $hdr) {
                $this->minfo[$key]['cache'] = 1;
                $this->model[$key]['size']  = shmop_size($shm) - $this->shm_header;
                $this->model[$key]['bin']   = $shm;
            }
        }

        if (!isset($this->minfo[$key]['cache'])) {
            $fh = @fopen($path, 'rb');
            if ($fh === false) {
                throw new RuntimeException('Cannot open ' . $path);
            }
            $this->minfo[$key]['cache'] = 0;
            $this->model[$key]['bin']   = $fh;
            $this->model[$key]['size']  = (int) @filesize($path);
        }

        [$magic, $version, $size] = $key === 'range'
            ? [$this->trie_magic, $this->trie_version, $this->trie_header_size]
            : [$this->loc_magic, $this->loc_version, $this->loc_header_size];
        $h                        = $this->read($key, $this->meta_size, $size);
        if (strlen($h) !== $size || substr($h, 0, 4) !== $magic || ord($h[4]) !== $version) {
            unset($this->minfo[$key]['cache']);
            throw new RuntimeException("$key file is not a valid IP Flow v$version file (rebuild it)");
        }
        if ($key === 'range') {
            $r                          = unpack('Nv4/Nv6', $h, 8);
            $this->minfo['range']['v4'] = $r['v4'];
            $this->minfo['range']['v6'] = $r['v6'];
        }
    }

    private function read(string $name, int $off, int $len): string
    {
        $size = $this->model[$name]['size'];
        if ($off < 0 || $off >= $size || $len <= 0) {
            return '';
        }
        $len = min($len, $size - $off);

        $wo = $this->model[$name]['win_off'];
        $w  = $this->model[$name]['win'];
        if ($off >= $wo && $off + $len <= $wo + strlen($w)) {
            return substr($w, $off - $wo, $len);
        }

        $fetch = min(max($len, $this->window), $size - $off);
        if ($this->minfo[$name]['cache']) {
            $d = @shmop_read($this->model[$name]['bin'], $this->shm_header + $off, $fetch);
        } else {
            fseek($this->model[$name]['bin'], $off);
            $d = fread($this->model[$name]['bin'], $fetch);
        }
        $d = is_string($d) ? $d : '';

        $this->model[$name]['win']     = $d;
        $this->model[$name]['win_off'] = $off;
        return substr($d, 0, $len);
    }
}