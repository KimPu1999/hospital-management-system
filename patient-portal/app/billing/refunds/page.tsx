import PatientBillingPage from '../../../components/PatientBillingPage';
export default function Refunds() { return <PatientBillingPage title="Refund requests" subtitle="Refund records remain subject to hospital financial approval." endpoint="/patient/billing/refunds" empty="No refund requests are available." />; }
