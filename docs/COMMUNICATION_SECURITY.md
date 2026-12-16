# Communication Security

Provider credentials and tokens are never returned by the API or stored in ordinary logs. Delivery webhooks require provider-specific authentication. Message access, participant changes, corrections, attachment access, alert acknowledgement, ticket assignment, moderation and CMS publication require audit evidence.

Clinical notifications are not automatically acknowledged by background jobs. Patient-visible support responses are separated from internal notes. Retention, legal hold, classification and export controls require organizational and jurisdictional approval before production activation.
