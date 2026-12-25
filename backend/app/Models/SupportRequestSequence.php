<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportRequestSequence extends Model
{
    protected $table = 'ticket_sequences';

    protected $primaryKey = 'year';

    public $incrementing = false;

    protected $keyType = 'int';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'year',
        'last_number',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'last_number' => 'integer',
        ];
    }

    public static function formatCode(int $year, int $number): string
    {
        return sprintf('KIOT-%04d-%04d', $year, $number);
    }
}
