import PatientBillingPage from '../../components/PatientBillingPage';
export default function AdmissionBilling() { return <PatientBillingPage title="Billing dashboard" subtitle="Canonical posted invoices, verified payments, deposits and insurance state." endpoint="/patient/billing/summary" empty="No authorized billing account is available." />; }
