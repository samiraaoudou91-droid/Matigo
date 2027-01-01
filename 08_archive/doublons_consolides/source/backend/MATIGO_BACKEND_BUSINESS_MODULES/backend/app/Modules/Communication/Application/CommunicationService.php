<?php

declare(strict_types=1);

namespace App\Modules\Communication\Application;

use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CommunicationService
{
    public function __construct(private readonly PermissionChecker $permissions, private readonly AuditLogger $audit) {}

    public function createConversation(array $input, int $actorId, ?string $ip = null): int
    {
        $this->authorize($actorId);
        $participants = array_values(array_unique(array_map('intval', $input['participants'] ?? [])));
        $participants = array_values(array_filter($participants, static fn (int $id): bool => $id > 0 && $id !== $actorId));
        if (count($participants) > 49) throw ValidationException::withMessages(['participants' => 'Maximum 49 participants supplémentaires.']);
        if (($input['type_conversation'] ?? null) === 'PRIVEE' && count($participants) !== 1) throw ValidationException::withMessages(['participants' => 'Une conversation privée doit réunir exactement deux utilisateurs.']);
        if (($input['type_conversation'] ?? null) === 'GROUPE' && count($participants) < 1) throw ValidationException::withMessages(['participants' => 'Une conversation de groupe doit avoir au moins un autre participant.']);
        return DB::transaction(function () use ($input, $participants, $actorId, $ip): int {
            if ($participants !== [] && DB::table('UTILISATEUR')->whereIn('id_user', $participants)->where('statut', 'ACTIF')->count() !== count($participants)) {
                throw ValidationException::withMessages(['participants' => 'Un ou plusieurs participants sont inexistants ou inactifs.']);
            }
            $id = (int) DB::table('CONVERSATION')->insertGetId([
                'date_creation' => now(), 'titre' => $input['titre'] ?? null,
                'type_conversation' => $input['type_conversation'], 'id_createur' => $actorId,
            ], 'id_conversation');
            // Le trigger PostgreSQL du MPD ajoute automatiquement le créateur comme participant.
            foreach ($participants as $userId) DB::table('PARTICIPATION')->insert(['date_adhesion' => now(), 'statut' => 'ACTIF', 'id_conversation' => $id, 'id_user' => $userId]);
            $this->audit->record('CONVERSATION_CREATED', 'CONVERSATION', $id, $actorId, $ip, null, [], ['createur' => $actorId, 'participants' => $participants]);
            return $id;
        }, 3);
    }

    public function sendMessage(int $conversationId, string $content, int $actorId, ?string $ip = null): int
    {
        $this->authorize($actorId);
        $content = trim($content);
        if ($content === '' || mb_strlen($content) > 10000) throw ValidationException::withMessages(['contenu' => 'Le message doit contenir entre 1 et 10 000 caractères.']);
        return DB::transaction(function () use ($conversationId, $content, $actorId, $ip): int {
            $participant = DB::table('PARTICIPATION')->where('id_conversation', $conversationId)->where('id_user', $actorId)->where('statut', 'ACTIF')->exists();
            if (!$participant) throw new AuthorizationException('Vous ne participez pas à cette conversation.');
            $id = (int) DB::table('MESSAGE')->insertGetId(['contenu' => $content, 'date_envoi' => now(), 'statut' => 'ENVOYE', 'id_user' => $actorId, 'id_conversation' => $conversationId], 'id_message');
            $recipients = DB::table('PARTICIPATION')->where('id_conversation', $conversationId)->where('statut', 'ACTIF')->where('id_user', '<>', $actorId)->pluck('id_user');
            foreach ($recipients as $recipientId) {
                DB::table('NOTIFICATION')->insert(['titre' => 'Nouveau message', 'contenu' => mb_substr($content, 0, 500), 'type_notification' => 'MESSAGE', 'statut_lecture' => 'NON_LUE', 'date_envoi' => now(), 'id_user' => $recipientId]);
            }
            $this->audit->record('MESSAGE_SENT', 'MESSAGE', $id, $actorId, $ip, null, [], ['id_conversation' => $conversationId, 'destinataires' => $recipients->count()]);
            return $id;
        }, 3);
    }

    private function authorize(int $actorId): void
    {
        if (!$this->permissions->allows($actorId, 'communication.use')) throw new AuthorizationException('Permission communication.use requise.');
    }
}
