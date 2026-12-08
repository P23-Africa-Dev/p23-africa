<?php

namespace App\Bridge;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Throwable;

/**
 * The Marketing Engine user who triggered a bridge action, sent as
 *   X-Acting-User: {"email": "...", "name": "...", "role": "..."}
 *
 * Used only for attribution (activity log). Authorization is enforced by
 * the Marketing Engine before it calls the bridge.
 */
final class BridgeActor
{
    public const HEADER = 'X-Acting-User';

    /**
     * @param  array{email?: string, name?: string, role?: string}  $data
     */
    private function __construct(private readonly array $data, private readonly ?User $user) {}

    public static function fromRequest(Request $request): self
    {
        $data = json_decode((string) $request->header(self::HEADER, ''), true);
        $data = is_array($data) ? array_intersect_key($data, array_flip(['email', 'name', 'role'])) : [];

        $user = null;
        if (! empty($data['email']) && is_string($data['email'])) {
            // Old dashboard accounts are unique per (organization_id, email);
            // prefer the one without an organization (P23 Africa staff).
            $user = User::query()
                ->where('email', strtolower($data['email']))
                ->orderByRaw('organization_id is not null')
                ->first();
        }

        return new self($data, $user);
    }

    public function user(): ?User
    {
        return $this->user;
    }

    public function label(): string
    {
        return trim(($this->data['name'] ?? 'Marketing Engine user').' <'.($this->data['email'] ?? 'unknown').'>');
    }

    /**
     * Write an activity log entry; never fails the action.
     *
     * @param  array<string, mixed>  $properties
     */
    public function log(string $description, ?Model $subject = null, array $properties = []): void
    {
        try {
            $logger = activity('marketing-engine')
                ->withProperties($properties + ['via' => 'marketing-engine', 'acting_user' => $this->data]);

            if ($this->user) {
                $logger->causedBy($this->user);
            }

            if ($subject) {
                $logger->performedOn($subject);
            }

            $logger->log($description.' (via Marketing Engine by '.$this->label().')');
        } catch (Throwable $e) {
            report($e);
        }
    }
}
