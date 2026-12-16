# Laboratory orders

Laboratory orders are tenant- and patient-scoped, versioned records. Signed orders are not silently replaced; amendments preserve the previous snapshot. Accession identifiers are unique and immutable, while collection, testing, verification, approval, report release, and billing remain independent workflows.

The current API boundary returns empty data or `LABORATORY_SERVICE_NOT_CONFIGURED` until clinical ordering privileges, numbering, patient identity, and transaction services are connected.
