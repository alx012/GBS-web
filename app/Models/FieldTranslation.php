<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FieldTranslation extends Model
{
    use HasFactory;

    protected $fillable = [
        'table_name',
        'field_name',
        'chinese_name',
        'description',
    ];

    /**
     * 根據表格名稱和欄位名稱獲取中文名稱
     */
    public static function getChineseName($tableName, $fieldName)
    {
        $translation = self::where('table_name', $tableName)
            ->where('field_name', $fieldName)
            ->first();

        return $translation ? $translation->chinese_name : $fieldName;
    }

    /**
     * 獲取指定表格的所有欄位翻譯
     */
    public static function getTableTranslations($tableName)
    {
        return self::where('table_name', $tableName)
            ->pluck('chinese_name', 'field_name');
    }
}
