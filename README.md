# DoorSplit Drupal Module

A Drupal module that connects your site to [DoorSplit](https://doorsplit.app) — the ticketing platform for venues, bands, promoters, and live event organizers.

## Features

- **Authentication** — Sign in with your DoorSplit account via [EngagePlus](https://engageplus.id).
- **Organization Management** — Create, view, and edit organizations (bands, venues, promoters).
- **Event Management** — Create, edit, publish, and delete events with tiered pricing, capacity, and scheduling.
- **Embed Widget** — Display upcoming events on any page using the DoorSplit Events block. Each event card links directly to the DoorSplit checkout for ticket purchases.

## Requirements

- Drupal 9, 10, or 11
- PHP 7.4+
- A DoorSplit account ([sign up free](https://doorsplit.app))

## Installation

1. Copy the `doorsplit/` directory into your Drupal installation's `modules/custom/` directory (or `modules/contrib/`).
2. Enable the module:
   ```bash
   drush en doorsplit
   ```
   Or go to **Extend** in the Drupal admin and enable **DoorSplit**.
3. Navigate to **Configuration → Web services → DoorSplit** and sign in with your DoorSplit account.

## Usage

### Admin Panel

After enabling the module, go to **Configuration → Web services → DoorSplit**. The admin panel has four tabs:

| Tab | Description |
| --- | --- |
| **Connection** | Sign in / disconnect your DoorSplit account |
| **Organizations** | Create and manage your organizations |
| **Events** | Create, edit, publish, and delete events |
| **Embed Widget** | Copy embed snippets and configure the events block |

### Displaying Events (Block)

1. Go to **Structure → Block layout**.
2. Click **Place block** in the desired region.
3. Search for **DoorSplit Events** and place it.
4. Configure the block with your **Organization ID** or a specific **Event ID**.
5. Choose a theme (`light` or `dark`).

### Displaying Events (Custom Template)

You can also embed events directly in any Twig template or custom HTML:

**All events for an organization:**
```html
<div id="doorsplit-events"></div>
<script src="https://api.doorsplit.app/widget/v1/embed.js"
  data-doorsplit
  data-org-id="YOUR_ORG_ID"
  data-container="doorsplit-events"
  async></script>
```

**Single event:**
```html
<div id="doorsplit-events"></div>
<script src="https://api.doorsplit.app/widget/v1/embed.js"
  data-doorsplit
  data-event-id="EVENT_ID"
  data-container="doorsplit-events"
  async></script>
```

**Attributes:**

| Attribute | Description |
| --- | --- |
| `data-org-id` | Show all upcoming events for an organization |
| `data-event-id` | Show a single event |
| `data-theme` | `"light"` (default) or `"dark"` |
| `data-container` | ID of the target DOM element |

## External Services

This module communicates with:

- **DoorSplit API** (`https://api.doorsplit.app`) — event and organization management. [API docs](https://doorsplit.app/docs)
- **EngagePlus** (`https://doorsplit.auth.engageplus.id`) — authentication widget. [EngagePlus](https://engageplus.id)
- **DoorSplit Embed** (`https://api.doorsplit.app/widget/v1/embed.js`) — frontend event cards.

No user data is stored in your Drupal database beyond an encrypted access token in the state system.

## Permissions

| Permission | Description |
| --- | --- |
| `administer doorsplit` | Manage DoorSplit connection, organizations, and events |

## License

GPL-2.0-or-later
