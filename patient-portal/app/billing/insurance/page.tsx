import PatientBillingPage from '../../../components/PatientBillingPage';
export default function Insurance() { return <PatientBillingPage title="Insurance" subtitle="Authorized policies, eligibility and claim status." endpoint="/patient/billing/insurance" empty="No authorized insurance information is available." />; }
