# Alerts in the company Hub

[mon-o-lith](https://github.com/SilenceWF/mon-o-lith) is the company's intranet front page. When this link is on, it shows:

| Who | What |
| --- | --- |
| Security officer | requests to approve; the access review to start or finish |
| IT | changes to make; requests where their opinion is asked |
| Whoever asked | waiting, approved, done or denied (answers stay 5 days) |

## What leaves this app

Only an **email address, a title (with a count or request number), a date and a link**. No names of systems, doors, cards or
reasons. People without an email address cannot be told this way; their manager, who asked for them, is.

## Set it up

1. In the Hub: *Administration → Settings → Connected apps*, name it `Access`, **Connect**, copy the secret (shown once).
2. Here: **Admin → Settings → Hub alerts**: the Hub's address, the same short id (`access`), the secret; tick **Send alerts**.
3. **Save and test**, then **Save and send now**.
4. For a tile on the Hub's home page: in the Hub, *Administration → App tiles → Link*.

The list is sent right after each change and every hour (`php artisan hub:sync`). The protocol is in the Hub's
[docs/INTEGRATIONS.md](https://github.com/SilenceWF/mon-o-lith/blob/main/docs/INTEGRATIONS.md).
