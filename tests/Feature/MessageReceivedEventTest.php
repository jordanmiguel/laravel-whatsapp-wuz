<?php

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use JordanMiguel\Wuz\Actions\HandleWebhookCallbackAction;
use JordanMiguel\Wuz\Events\MessageReceived;
use JordanMiguel\Wuz\Models\WuzDevice;
use JordanMiguel\Wuz\Tests\Fixtures\TestOwner;

beforeEach(function () {
    Http::preventStrayRequests();
    Event::fake();
});

/**
 * whatsmeow's MessageInfo as WuzAPI forwards it: every JID is plain text.
 *
 * @param  array<string, mixed>  $info
 */
function messagePayload(array $message, array $info = []): array
{
    return [
        'type' => 'Message',
        'Info' => [
            'Chat' => '5511999999999@s.whatsapp.net',
            'Sender' => '5511999999999@s.whatsapp.net',
            'IsFromMe' => false,
            'IsGroup' => false,
            'AddressingMode' => 'pn',
            'SenderAlt' => '',
            'RecipientAlt' => '',
            ...$info,
        ],
        'Message' => $message,
    ];
}

it('dispatches MessageReceived with parsed text fields', function () {
    $owner = TestOwner::create(['name' => 'Test']);
    $device = WuzDevice::factory()->for($owner, 'owner')->create(['token' => 'msg-token']);

    app(HandleWebhookCallbackAction::class)->handle(
        'msg-token',
        messagePayload(['conversation' => 'Hello!']),
    );

    Event::assertDispatched(MessageReceived::class, function (MessageReceived $event) use ($device) {
        return $event->device->id === $device->id
            && $event->type === 'text'
            && $event->chatJid === '5511999999999@s.whatsapp.net'
            && $event->senderJid === '5511999999999@s.whatsapp.net'
            && $event->isGroup === false
            && $event->content === 'Hello!'
            && is_array($event->payload);
    });
});

it('parses extendedTextMessage as text', function () {
    $owner = TestOwner::create(['name' => 'Test']);
    WuzDevice::factory()->for($owner, 'owner')->create(['token' => 't']);

    app(HandleWebhookCallbackAction::class)->handle(
        't',
        messagePayload(['extendedTextMessage' => ['text' => 'extended hello']]),
    );

    Event::assertDispatched(MessageReceived::class, fn ($e) =>
        $e->type === 'text' && $e->content === 'extended hello'
    );
});

it('parses imageMessage with caption', function () {
    $owner = TestOwner::create(['name' => 'Test']);
    WuzDevice::factory()->for($owner, 'owner')->create(['token' => 't']);

    app(HandleWebhookCallbackAction::class)->handle(
        't',
        messagePayload(['imageMessage' => ['caption' => 'a photo', 'url' => 'https://x']]),
    );

    Event::assertDispatched(MessageReceived::class, fn ($e) =>
        $e->type === 'image' && $e->content === 'a photo'
    );
});

it('parses videoMessage with caption', function () {
    $owner = TestOwner::create(['name' => 'Test']);
    WuzDevice::factory()->for($owner, 'owner')->create(['token' => 't']);

    app(HandleWebhookCallbackAction::class)->handle(
        't',
        messagePayload(['videoMessage' => ['caption' => 'a clip']]),
    );

    Event::assertDispatched(MessageReceived::class, fn ($e) =>
        $e->type === 'video' && $e->content === 'a clip'
    );
});

it('parses documentMessage with filename', function () {
    $owner = TestOwner::create(['name' => 'Test']);
    WuzDevice::factory()->for($owner, 'owner')->create(['token' => 't']);

    app(HandleWebhookCallbackAction::class)->handle(
        't',
        messagePayload(['documentMessage' => ['fileName' => 'report.pdf']]),
    );

    Event::assertDispatched(MessageReceived::class, fn ($e) =>
        $e->type === 'document' && $e->content === 'report.pdf'
    );
});

it('identifies the sender by phone number when WhatsApp addresses the chat by LID', function () {
    $owner = TestOwner::create(['name' => 'Test']);
    WuzDevice::factory()->for($owner, 'owner')->create(['token' => 't']);

    app(HandleWebhookCallbackAction::class)->handle('t', messagePayload(['conversation' => 'oi'], [
        'Chat' => '243808616845420@lid',
        'Sender' => '243808616845420:12@lid',
        'AddressingMode' => 'lid',
        'SenderAlt' => '5511999999999:12@s.whatsapp.net',
    ]));

    Event::assertDispatched(MessageReceived::class, fn ($e) =>
        $e->senderJid === '5511999999999@s.whatsapp.net'
        && $e->chatJid === '5511999999999@s.whatsapp.net'
    );
});

it('keeps the LID when WhatsApp gives no phone number for the sender', function () {
    $owner = TestOwner::create(['name' => 'Test']);
    WuzDevice::factory()->for($owner, 'owner')->create(['token' => 't']);

    app(HandleWebhookCallbackAction::class)->handle('t', messagePayload(['conversation' => 'oi'], [
        'Chat' => '243808616845420@lid',
        'Sender' => '243808616845420@lid',
    ]));

    Event::assertDispatched(MessageReceived::class, fn ($e) => $e->senderJid === '243808616845420@lid');
});

it('drops the device part of the sender, so its digits are only the phone number', function () {
    $owner = TestOwner::create(['name' => 'Test']);
    WuzDevice::factory()->for($owner, 'owner')->create(['token' => 't']);

    app(HandleWebhookCallbackAction::class)->handle('t', messagePayload(['conversation' => 'oi'], [
        'Sender' => '5511999999999.0:12@s.whatsapp.net',
    ]));

    Event::assertDispatched(MessageReceived::class, fn ($e) => $e->senderJid === '5511999999999@s.whatsapp.net');
});

it('flags group messages and keeps the group as the chat', function () {
    $owner = TestOwner::create(['name' => 'Test']);
    WuzDevice::factory()->for($owner, 'owner')->create(['token' => 't']);

    app(HandleWebhookCallbackAction::class)->handle('t', messagePayload(['conversation' => 'PARAR'], [
        'Chat' => '120363021234567890@g.us',
        'IsGroup' => true,
    ]));

    Event::assertDispatched(MessageReceived::class, fn ($e) =>
        $e->isGroup === true
        && $e->chatJid === '120363021234567890@g.us'
        && $e->senderJid === '5511999999999@s.whatsapp.net'
    );
});

it('does not report messages the device itself sent as received', function () {
    $owner = TestOwner::create(['name' => 'Test']);
    WuzDevice::factory()->for($owner, 'owner')->create(['token' => 't']);

    app(HandleWebhookCallbackAction::class)->handle('t', messagePayload(['conversation' => 'oi'], ['IsFromMe' => true]));

    Event::assertNotDispatched(MessageReceived::class);
});

it('does not dispatch MessageReceived when the chat is missing', function () {
    $owner = TestOwner::create(['name' => 'Test']);
    WuzDevice::factory()->for($owner, 'owner')->create(['token' => 't']);

    app(HandleWebhookCallbackAction::class)->handle('t', messagePayload(['conversation' => 'orphan'], ['Chat' => '']));

    Event::assertNotDispatched(MessageReceived::class);
});
