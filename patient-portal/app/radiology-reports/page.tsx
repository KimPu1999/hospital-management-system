import PortalCollectionPage from '../../components/PortalCollectionPage';
export default function RadiologyReports() { return <PortalCollectionPage title="Radiology reports" subtitle="Released reports only; image access is controlled separately." endpoint="/patient/radiology/reports" empty="No released radiology reports are available." />; }
