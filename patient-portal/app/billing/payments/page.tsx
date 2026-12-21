import PatientBillingPage from '../../../components/PatientBillingPage';
export default function Payments() { return <PatientBillingPage title="Payment history" subtitle="Verified payments only." endpoint="/patient/billing/payments" empty="No verified payments are available." />; }
