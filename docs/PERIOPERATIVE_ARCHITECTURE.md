# Phase 15 perioperative architecture

Phase 15 adds tenant-scoped boundaries for operation theatre administration, rooms, surgical procedure catalog, requests, cases, reservations, teams, preoperative assessment, consent, safety verification, instruments/CSSD, consumables, implants, anesthesia, intraoperative events, specimens, operative notes, PACU, postoperative transfer, and billing/quality references.

Existing patient, practitioner, encounter, medication, observation, eMAR, inventory, specimen, clinical note, consent, audit, and billing services remain canonical. The placeholder API returns empty data and refuses clinical writes until qualified services and institutional validation are configured.
