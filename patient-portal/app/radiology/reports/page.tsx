import PortalCollectionPage from '../../../components/PortalCollectionPage';
export default function RadiologyReportList() { return <PortalCollectionPage title="Radiology reports" subtitle="Final released reports only." endpoint="/patient/radiology/reports" empty="No released radiology reports are available." />; }
