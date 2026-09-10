Analytics aggregation

Run the aggregator periodically to populate `tbl_analytics_daily` from raw `tbl_analytics_events`.

Cron example (every hour):

```
0 * * * * cd /path/to/EVANTO/KIMRAH && /usr/bin/php scripts/aggregate_analytics.php >> var/log/analytics_agg.log 2>&1
```

Or run for a specific day (CLI):

```
php scripts/aggregate_analytics.php 2025-11-15
```

Notes:
- The script is idempotent for a given day (it upserts metrics into `tbl_analytics_daily`).
- Prefer running hourly or every few minutes for near-real-time dashboards, or daily for nightly summaries.
- Ensure `style/admin/inc/config.php` provides a PDO `$pdo` connection.
