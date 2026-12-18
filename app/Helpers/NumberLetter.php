<?php

namespace App\Helpers;

class NumberLetter
{
    private static $UNIDADES = [
        '',
        'un ',
        'dos ',
        'tres ',
        'cuatro ',
        'cinco ',
        'seis ',
        'siete ',
        'ocho ',
        'nueve ',
        'diez ',
        'once ',
        'doce ',
        'trece ',
        'catorce ',
        'quince ',
        'dieciseis ',
        'diecisiete ',
        'dieciocho ',
        'diecinueve ',
        'veinte '
    ];

    private static $DECENAS = [
        'venti',
        'treinta ',
        'cuarenta ',
        'cincuenta ',
        'sesenta ',
        'setenta ',
        'ochenta ',
        'noventa ',
        'cien '
    ];

    private static $CENTENAS = [
        'ciento ',
        'doscientos ',
        'trescientos ',
        'cuatrocientos ',
        'quinientos ',
        'seiscientos ',
        'setecientos ',
        'ochocientos ',
        'novecientos '
    ];

    // Nombres propios del 21 al 29 (VEINTIUNO, VEINTIDOS, ...)
    private static $VEINTI = [
        21 => 'veintiuno ',
        22 => 'veintidos ',
        23 => 'veintitres ',
        24 => 'veinticuatro ',
        25 => 'veinticinco ',
        26 => 'veintiseis ',
        27 => 'veintisiete ',
        28 => 'veintiocho ',
        29 => 'veintinueve ',
    ];

    public static function convertToLetter($number, $currency = '', $format = false, $decimals = '')
    {
        $base_number = $number;
        $decNumberStr = '00';
        $converted = '';
        $decimales = '';

        if (($base_number < 0) || ($base_number > 999999999)) {
            return 'No es posible convertir el numero en letras';
        }

        $div_decimales = explode('.', $base_number);

        if (count($div_decimales) > 1) {
            $base_number = $div_decimales[0];
            $decNumberStr = str_pad($div_decimales[1], 2, '0', STR_PAD_RIGHT);
            //            dd($decNumberStr);
            if (strlen($decNumberStr) == 2) {
                $decNumberStrFill = str_pad($decNumberStr, 9, '0', STR_PAD_LEFT);
                $decCientos = substr($decNumberStrFill, 6);
                $decimales = self::convertGroup($decCientos);
            }
        }

        $numberStr = (string) $base_number;
        $numberStrFill = str_pad($numberStr, 9, '0', STR_PAD_LEFT);
        $millones = substr($numberStrFill, 0, 3);
        $miles = substr($numberStrFill, 3, 3);
        $cientos = substr($numberStrFill, 6);

        if (intval($millones) > 0) {
            if ($millones == '001') {
                $converted .= 'un millon ';
            } else if (intval($millones) > 0) {
                $converted .= sprintf('%smillones ', self::convertGroup($millones));
            }
        }

        if (intval($miles) > 0) {
            if ($miles == '001') {
                $converted .= 'mil ';
            } else if (intval($miles) > 0) {
                $converted .= sprintf('%smil ', self::convertGroup($miles));
            }
        }

        if (intval($cientos) > 0) {
            if ($cientos == '001') {
                $converted .= 'un ';
            } else if (intval($cientos) > 0) {
                $converted .= sprintf('%s ', self::convertGroup($cientos));
            }
        }

        if (intval($base_number) === 0) {
            $converted = 'Cero ';
        }

        // Se limpian los espacios sobrantes para no dejar dobles espacios
        // entre el número y "con" (p. ej. "Ochenta y seis con 20/100").
        $converted = ucfirst(trim($converted));

        if ($format) {
            $valor_convertido = number_format($number, 2, ',', '.') . ' (' . $converted . ' ' . $decNumberStr . '/100 ' . trim($currency) . ')';
        } else {
            $valor_convertido = $converted . ' con ' . $decNumberStr . '/100 ' . trim($currency);
        }

        return $valor_convertido;
    }

    private static function convertGroup($n)
    {
        $output = '';

        if ($n == '100') {
            $output = "cien ";
        } else if ($n[0] !== '0') {
            $output = self::$CENTENAS[$n[0] - 1];
        }

        $k = intval(substr($n, 1));

        if ($k >= 21 && $k <= 29) {
            $output .= self::$VEINTI[$k];
        } elseif ($k <= 20) {
            $output .= self::$UNIDADES[$k];
        } else {
            if (($k > 30) && ($n[2] !== '0')) {
                $output .= sprintf('%sy %s', self::$DECENAS[intval($n[1]) - 2], self::$UNIDADES[intval($n[2])]);
            } else {
                $output .= sprintf('%s%s', self::$DECENAS[intval($n[1]) - 2], self::$UNIDADES[intval($n[2])]);
            }
        }

        return $output;
    }
}
