<?php

namespace JordanMiguel\Wuz\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use JordanMiguel\Wuz\Models\WuzDevice;

class MessageReceived
{
    use Dispatchable, SerializesModels;

    /**
     * @param  string  $type  'text' | 'image' | 'video' | 'document'
     * @param  string  $chatJid  the group in a group chat, otherwise the same address as the sender
     * @param  ?string  $senderJid  the phone number JID whenever WhatsApp gives one, the LID otherwise
     * @param  array<string, mixed>  $payload  raw WUZ webhook payload
     * @param  bool  $isGroup  a group chat, a broadcast list or a status update
     */
    public function __construct(
        public readonly WuzDevice $device,
        public readonly string $type,
        public readonly string $chatJid,
        public readonly ?string $senderJid,
        public readonly ?string $content,
        public readonly array $payload,
        public readonly bool $isGroup = false,
    ) {}
}
