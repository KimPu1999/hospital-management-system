import PortalCollectionPage from '../../../components/PortalCollectionPage';
export default function RadiologyStudies() { return <PortalCollectionPage title="Imaging studies" subtitle="Study metadata is separated from image-viewer grants." endpoint="/patient/radiology/studies" empty="No released imaging studies are available." />; }
