import PatientBillingPage from '../../../components/PatientBillingPage';
export default function Deposits() { return <PatientBillingPage title="Deposits" subtitle="Canonical patient deposit ledger records." endpoint="/patient/billing/deposits" empty="No deposit records are available." />; }
