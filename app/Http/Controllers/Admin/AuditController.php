<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Models\Audit;

class AuditController extends Controller
{
    public const PER_PAGE = 25;
    public const EVENTS = ['created', 'updated', 'deleted', 'restored'];

    /** Fields whose values are never shown. */
    private const MASKED = ['password', 'remember_token'];

    public function index(Request $request)
    {
        // Filters come from the query string; invalid values are ignored rather than bounced.
        $date = function ($value) {
            try {
                return $value ? Carbon::parse($value)->toDateString() : null;
            } catch (\Throwable $e) {
                return null;
            }
        };
        $str = function ($key) use ($request) {
            $value = $request->query($key);
            return is_string($value) ? trim($value) : '';
        };
        $filters = [
            'q' => mb_substr($str('q'), 0, 100) ?: null,
            'event' => in_array($str('event'), self::EVENTS, true) ? $str('event') : null,
            'type' => $str('type') ?: null,
            'user' => ctype_digit($str('user')) ? (int) $str('user') : null,
            'from' => $date($str('from')),
            'to' => $date($str('to')),
        ];

        $query = Audit::query()->with('user');

        if (!empty($filters['event'])) {
            $query->where('event', $filters['event']);
        }
        if (!empty($filters['type'])) {
            $query->where('auditable_type', $filters['type']);
        }
        if (!empty($filters['user'])) {
            $query->where('user_id', $filters['user']);
        }
        if (!empty($filters['from'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['from'])->startOfDay());
        }
        if (!empty($filters['to'])) {
            $query->where('created_at', '<=', Carbon::parse($filters['to'])->endOfDay());
        }
        if (!empty($filters['q'])) {
            $term = trim($filters['q']);
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
            $query->where(function ($q) use ($term, $like) {
                $q->where('old_values', 'like', $like)
                    ->orWhere('new_values', 'like', $like)
                    ->orWhere('auditable_type', 'like', $like)
                    ->orWhere('url', 'like', $like);
                if (preg_match('/^#?(\d+)$/', $term, $m)) {
                    $q->orWhere('auditable_id', (int) $m[1]);
                }
            });
        }

        $audits = $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        $audits->getCollection()->transform(function (Audit $audit) {
            $audit->changes = $this->changes($audit);
            return $audit;
        });

        $days = $audits->getCollection()->groupBy(function (Audit $audit) {
            return $audit->created_at->toDateString();
        });

        $types = Audit::query()->distinct()->orderBy('auditable_type')->pluck('auditable_type')
            ->mapWithKeys(function ($type) {
                return [$type => self::recordLabel($type)];
            });

        $users = User::whereIn('id', Audit::query()->whereNotNull('user_id')->distinct()->pluck('user_id'))
            ->orderBy('name')->pluck('name', 'id');

        return view('admin.audit', [
            'audits' => $audits,
            'days' => $days,
            'types' => $types,
            'users' => $users,
            'filters' => $filters,
            'filtered' => collect($filters)->filter(function ($v) { return $v !== null && $v !== ''; })->isNotEmpty(),
        ]);
    }

    /** "App\Models\Admin\Account_Balance" => "Account balance", "PV_Numbers" => "PV numbers". */
    public static function recordLabel(string $type): string
    {
        $words = preg_split('/[_\s]+|(?<=[a-z])(?=[A-Z])/', class_basename($type), -1, PREG_SPLIT_NO_EMPTY);
        $words = array_map(function ($word, $i) {
            return ctype_upper($word) ? $word : ($i === 0 ? ucfirst(strtolower($word)) : strtolower($word));
        }, $words, array_keys($words));

        return implode(' ', $words);
    }

    /**
     * One row per changed field: [field, old, new]. Created records only have new values,
     * deleted ones only old values.
     */
    private function changes(Audit $audit): array
    {
        $old = (array) $audit->old_values;
        $new = (array) $audit->new_values;
        $rows = [];

        foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $field) {
            $masked = in_array($field, self::MASKED, true);
            $rows[] = [
                'field' => $this->fieldLabel($field),
                'old' => array_key_exists($field, $old) ? ($masked ? '••••••' : $this->display($old[$field])) : null,
                'new' => array_key_exists($field, $new) ? ($masked ? '••••••' : $this->display($new[$field])) : null,
            ];
        }

        return $rows;
    }

    /** "dd_signature_id" => "DD signature ID". */
    private function fieldLabel(string $field): string
    {
        $words = explode(' ', strtolower(trim(str_replace('_', ' ', $field))));
        $words = array_map(function ($word) {
            return in_array($word, ['cc', 'dd', 'id', 'pv', 'ip', 'sms', 'url'], true) ? strtoupper($word) : $word;
        }, $words);

        return ucfirst(implode(' ', $words));
    }

    private function display($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if (!is_scalar($value)) {
            return json_encode($value);
        }

        $value = (string) $value;
        if (strpos($value, '<') !== false) {
            $text = trim(preg_replace('/\s+/', ' ', strip_tags($value)));
            return $text !== '' ? $text : (stripos($value, '<img') !== false ? '[image]' : '');
        }

        return $value;
    }
}
