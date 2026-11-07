<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * What an installer did: who, in which hotel, what and on what, and who said it (the server for a request it served, the app for what it did itself).
 * Never changed, never deleted by the app.
 */
class InstallerAudit extends Model
{
    public $table = 'installer_audit';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime', 'detail' => 'array'];

    // the words that must never be written down
    private const SECRET = '/pass|token|secret|code|key/i';

    public static function clean($detail): ?array
    {
        if (!is_array($detail)) {
          return null;
        }
        $out = [];
        foreach ($detail as $key => $value) {
          if (preg_match(self::SECRET, (string) $key)) {
            continue;
          }
          $out[$key] = is_array($value) ? self::clean($value) : (is_scalar($value) || $value === null ? $value : null);
        }
        $json = json_encode($out);
        if ($json !== false && strlen($json) > 3000) {
          return ['truncated' => true];
        }
        return $out;
    }

    public static function record(array $row): self
    {
        $row['detail'] = isset($row['detail']) ? self::clean($row['detail']) : null;
        $row['created_at'] = $row['created_at'] ?? now();
        $audit = new self();
        $audit->forceFill($row);
        $audit->save();
        return $audit;
    }
}
