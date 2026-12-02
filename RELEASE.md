> v0.1.1 ~ "Fleetbase Hosted Routing by default"

---
## Highlights

- **Route optimization works without setup.** The default VROOM service is now Fleetbase Hosted Routing (`https://vroom.routing.fleetbase.io`) instead of Verso's hosted service, which needs its own paid key.
- **The install's routing key.** With no VROOM key set, the hosted service uses the install's hosted routing key: the key in the Valhalla settings, saved by core-api `routing:register` or set as `VALHALLA_API_KEY`. That key is only ever sent to the hosted service, in an `X-Api-Key` header, never to an organization's own server.
- **Endpoint mode follows the host.** Unset, it is `binary` for the hosted service and `saas` for any other host. Saved modes and `VROOM_ENDPOINT_MODE` are kept.
- **Plan limits** come from the key's plan: Community allows 25 jobs per request and 10 optimizations a month; paid plans more; Fleetbase Cloud unlimited. Over the job limit answers 413, over the monthly limit 429.

---
## Upgrading

- An install that saved a host in Admin → VROOM keeps it; one that never saved a host moves to the hosted service.
- No migrations.
