import PatientBillingPage from '../../../components/PatientBillingPage';
export default function Invoices() { return <PatientBillingPage title="Invoices" subtitle="Posted invoices from authorized billing accounts." endpoint="/patient/billing/invoices" empty="No posted invoices are available." />; }
