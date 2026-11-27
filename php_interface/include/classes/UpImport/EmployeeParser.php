<?php

namespace Belveb\UpImport;

use Bitrix\Main\Type\Date;

final class EmployeeParser
{
    /**
     * Parse employee row from ZP_Full or increment.
     *
     * @param array<string, string> $row
     * @return array<string, mixed>|null null if row is invalid
     */
    public static function parse(array $row): ?array
    {
        $tab = self::normalizeTab($row['TabNumber'] ?? '');
        if ($tab === '') {
            return null;
        }

        $fio = trim($row['FIO'] ?? '');
        if ($fio === '') {
            return null;
        }

        $name = Name::parse($fio);
        $image = trim($row['Image'] ?? '');

        $dteinp = Dates::parse($row['DTEINP'] ?? '');
        $dteout = Dates::parse($row['DTEOUT'] ?? '');
        $brndte = Dates::parse($row['BRNDTE'] ?? '');

        $indexZp = trim($row['IndexZP'] ?? '');
        $level1 = trim($row['NAMELEVEL1'] ?? '');
        $level2 = trim($row['NAMELEVEL2'] ?? '');
        $level3 = trim($row['NAMELEVEL3'] ?? '');
        $level4 = trim($row['NAMELEVEL4'] ?? '');

        $leaf = '';
        foreach ([$level4, $level3, $level2, $level1] as $level) {
            if ($level !== '') {
                $leaf = $level;
                break;
            }
        }

        return [
            'tab' => $tab,
            'fio' => $fio,
            'lastName' => $name['LAST_NAME'],
            'name' => $name['NAME'],
            'secondName' => $name['SECOND_NAME'],
            'image' => $image,
            'position' => trim($row['DOL'] ?? ''),
            'dateIn' => $dteinp,
            'dateOut' => $dteout,
            'birthday' => $brndte,
            'indexZp' => $indexZp,
            'level1' => $level1,
            'level2' => $level2,
            'level3' => $level3,
            'level4' => $level4,
            'leaf' => $leaf,
            'cat' => trim($row['CAT'] ?? ''),
            'prizMather' => trim($row['PrizMather'] ?? ''),
            'email' => trim($row['EMAIL'] ?? ''),
            'residence' => trim($row['RESIDENCE'] ?? ''),
            'bik' => trim($row['BIK'] ?? ''),
            'aco' => trim($row['ACO'] ?? ''),
            'codCategory' => trim($row['CodCategory'] ?? ''),
            'codBusCategory' => trim($row['CodBusCategory'] ?? ''),
            'codBusFunction' => trim($row['CodBusFunction'] ?? ''),
            'dtedlm' => trim($row['DTEDLM'] ?? ''),
            'dtecntr' => trim($row['DTECNTR'] ?? ''),
            'nOrder' => trim($row['NOrder'] ?? ''),
            'brnplc' => trim($row['BRNPLC'] ?? ''),
            'account' => trim($row['ACCOUNT'] ?? ''),
            'doctyp' => trim($row['DOCTYP'] ?? ''),
            'docser' => trim($row['DOCSER'] ?? ''),
            'docnum' => trim($row['DOCNUM'] ?? ''),
            'dociss' => trim($row['DOCISS'] ?? ''),
            'docorg' => trim($row['DOCORG'] ?? ''),
            'prvnum' => trim($row['PRVNUM'] ?? ''),
            'dataEnd' => trim($row['DataEnd'] ?? ''),
            'cnap' => trim($row['CNAP'] ?? ''),
            'cnal' => trim($row['CNAL'] ?? ''),
            'sex' => trim($row['Sex'] ?? ''),
            'adrreg' => trim($row['ADRREG'] ?? ''),
            'indreg' => trim($row['INDREG'] ?? ''),
            'adrhom' => trim($row['ADRHOM'] ?? ''),
            'indhom' => trim($row['INDHOM'] ?? ''),
            'adrsoa' => trim($row['ADRSOA'] ?? ''),
            'adrobl' => trim($row['ADROBL'] ?? ''),
            'adrrai' => trim($row['ADRRAI'] ?? ''),
            'adrnpt' => trim($row['ADRNPT'] ?? ''),
            'adrnas' => trim($row['ADRNAS'] ?? ''),
            'adrstp' => trim($row['ADRSTP'] ?? ''),
            'adrsnm' => trim($row['ADRSNM'] ?? ''),
            'adrnbd' => trim($row['ADRNBD'] ?? ''),
            'adrkrp' => trim($row['ADRKRP'] ?? ''),
            'adrnbf' => trim($row['ADRNBF'] ?? ''),
        ];
    }

    /**
     * Normalize tab number: trim and remove leading zeros.
     */
    public static function normalizeTab(string $tab): string
    {
        $tab = trim($tab);
        if ($tab === '') {
            return '';
        }

        return ltrim($tab, '0') ?: '0';
    }

    /**
     * Detect file type from filename.
     */
    public static function detectType(string $filename): string
    {
        $filename = basename($filename);
        $lower = mb_strtolower($filename);

        if (preg_match('/^zp_?full/i', $lower)) {
            return 'full';
        }

        if (preg_match('/^zp\d{8}\.csv$/i', $lower)) {
            return 'incr';
        }

        if (preg_match('/^zp_?all/i', $lower)) {
            return 'absence';
        }

        if (preg_match('/^zp_?chief/i', $lower) || preg_match('/^zpchief/i', $lower)) {
            return 'chief';
        }

        return 'unknown';
    }
}
