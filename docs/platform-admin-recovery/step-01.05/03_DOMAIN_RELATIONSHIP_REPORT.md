# Domain relationships

Organization belongs to a tenant; hospital belongs to a tenant and may reference an organization; branch belongs to a hospital and tenant; department belongs to a hospital and may reference branch/parent department. The API validates referenced records and tenant compatibility before writes. Hospital groups are not present in the inspected schema.

