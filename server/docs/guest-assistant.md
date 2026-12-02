# The assistant of the guest app

An optional service of the hotel (off by default; its cost is the hotel's, counted from `assistant_messages`). The guest writes to it in the guest app: it answers about the hotel, asks for room services and controls the devices of the room.

## How it works

- The model (Claude, Messages API) is called **from the server only** (`App\Services\Assistant\ClaudeClient`); the key is `ANTHROPIC_API_KEY` in `.env`, one for the platform. `config/assistant.php` has the model (`ASSISTANT_MODEL`, default Haiku), the size of the history, the idle time and the limits.
- The model remembers nothing. Each message sends the last messages of the conversation again (`assistant.history`). The conversation belongs to the **booking of the token** (`token:guest`), never to a booking named in the request; the guard of the token already refuses another `booking_id` / `room_number`. A conversation is closed after `assistant.idle_minutes` without a message, or when the app sends `new_conversation=1`.
- What the model can do is a list of tools, checked on the server (`GuestAssistant`):
  - `request_service` (cleanup, laundry, dnd_on, dnd_off), `request_room_service` (items), `control_device` (switch on/off, curtain open/close/stop, ac on/off/set_temperature 16-30/set_fan).
  - They do **not** write to Firebase. The answer of `POST /api/reservations/guestAssistant` has `reply` (the text for the guest) and `actions` (a list the app does with the Firebase login of the guest; the rules of the database stay the last guard).
  - The devices of the room are sent by the app (`devices: [{key,label,type}]`); a device that is not in that list can not be controlled.
  - `get_menu` (items of the restaurants and coffee shops, price after the discount) and `add_to_cart` (refs `r<id>` / `c<id>`, one restaurant per cart): the server only answers with a `cart` action; the app fills its cart and opens the cart screen, where the guest presses Send. No order is made by the model.
  - Not given to the assistant: the door lock, SOS.
- Hotel information (gym, restaurant, breakfast time...) is free text in `projectsvariables.AssistantInfo`, put in the system prompt (cached). The assistant must not answer beyond it.

## Routes (`routes/reservations.php`)

| Route | Who | What |
|---|---|---|
| `POST guestAssistant` | guest | `message`, `devices[]`, `new_conversation` -> `{reply, actions[], conversation_id}`; errors: 403 `disabled`, 429 `limit`, 503 `unavailable` |
| `GET getAssistantSettings` | staff | `active`, `info`, `daily_limit`, `configured` |
| `POST setAssistantSettings` | Admin | `active`, `info`, `daily_limit` (messages a booking may send each day, default 40) |
| `GET getAssistantUsage` | Admin | messages and tokens per day (`days`) |

`AssistantInfo` is hidden from `getProjectVariables` (every app loads it); `AssistantActive` is there, so the app knows whether to show the assistant.

## Tests

`tests/Feature/GuestAssistantTest.php` (the model is faked with `Http::sequence`).
