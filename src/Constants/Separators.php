<?php

namespace App\Constants;

class Separators
{
    /**
     * Безопасный разделитель для GROUP_CONCAT
     */
    public const CONCAT_SEP_1 = '|';

    /**
     * Безопасный разделитель для GROUP_CONCAT
     */
    public const CONCAT_SEP_2 = '^';

    /**
     * Безопасный разделитель для GROUP_CONCAT
     */
    public const COMMA_SEPARATOR = ',';

    /**
     * Безопасный разделитель для ID-ов в GROUP_CONCAT
     */
    public const IDS_SEPARATOR = ',';
}