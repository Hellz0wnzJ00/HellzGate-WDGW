<div align="center">

<img src="avatar.png" width="144" alt="HellzGate WDGW">

# 🔴 HELLZGATE  //  WDGW

**Watch Dogs Go Wars · Discord edition**

[Game](https://wdgwars.pl) · [HellzGate](https://hellzgate.com) · [Original Sidekick](https://github.com/Kavitate/WDGWars-Sidekick)

</div>

## Field guide

Run a slash command in the designated stats channel. Successful results are visible to that channel. Errors are private.

Command | What you get
---|---
`/stats` | Official WDGWars player card, level, rank, progress, captures by type, recent activity and badge count
`/compare` | Two player cards side by side
`/leaderboards` | Global top 25 for today, this week, all time, gangs or bounty hunters
`/hellzgate` | Combined totals for the configured team roster
`/teamtop` | Up to 25 listed teammates ranked by captures over the last seven days
`/help` | Quick command reference

**How to read the numbers**  
The team views use a private list of game handles. Each refresh checks the public team field and skips private or missing profiles. Counts are summed across players and can include overlapping discoveries. A snapshot older than 30 hours is rejected. Game handles do not establish Discord identity.

## Host on IONOS

The [PHP edition](hosting/) receives signed Discord interactions over HTTPS. No running desktop, message content intent or administrator permission is required. Use a separate Discord application for this deployment.

1. Use PHP 8.4 with sodium and cURL. Put only `index.php`, `game.php` and `refresh.php` in a `wdgw` directory directly under the website root.
2. Create `hg-wdgw-private` one level **above** the website root. Keep this directory out of all served domains and restrict access to the hosting account. Copy [the example](hosting/config.example.php) there as `config.php`. Fill in IDs as strings, the public verification key, a dedicated [game API key](https://wdgwars.pl/profile/) and the private roster. Keep credentials out of Git.
3. Set the Discord interactions endpoint to the HTTPS URL ending in `/wdgw/index.php`. Install with the `applications.commands` scope. Restrict commands to the stats channel in Discord as well as in the configuration.
4. Run `python hosting/register.py` locally. It prompts for the dedicated bot token and registers six guild commands. The web host never needs that token.
5. Run `refresh.php` with the host's PHP CLI daily, including Mondays. Check the [IONOS PHP CLI paths](https://www.ionos.com/help/hosting/using-php-for-web-projects/executing-php-files-via-the-command-line-php-cli/) for your contract. The web endpoint rejects public refresh attempts. Leave the webhook blank to disable announcements. A configured Discord webhook enables Monday summaries and reports the highest new 10,000-capture milestone per player since the previous refresh. The first refresh sets a baseline.

Run `php hosting/test.php` with sodium enabled for offline checks. The game API calls run concurrently with a 1.7 second timeout so slow requests can return a retry message within [Discord's response window](https://docs.discord.com/developers/interactions/receiving-and-responding).

## Credits

Adapted by HellzGate on 2026-12-13 from [Kavitate’s WDGWars Sidekick](https://github.com/Kavitate/WDGWars-Sidekick). The PHP edition adds signed HTTP commands, team summaries and scheduled reporting. The [original setup notes](UPSTREAM.md) cover the separate Python gateway version, which now runs without the message content intent. See [GPL v3](LICENSE).

