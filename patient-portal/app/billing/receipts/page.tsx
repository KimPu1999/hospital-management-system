import PatientBillingPage from '../../../components/PatientBillingPage';
export default function Receipts() { return <PatientBillingPage title="Receipts" subtitle="Official receipts for verified payments." endpoint="/patient/billing/receipts" empty="No official receipts are available." />; }
