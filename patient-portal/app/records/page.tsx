import PortalCollectionPage from '../../components/PortalCollectionPage';
export default function Records(){return <PortalCollectionPage title="Health records" subtitle="Only verified and released information is shown" endpoint="/patient/health-records/laboratory-results" empty="No released laboratory records are available."/>}
