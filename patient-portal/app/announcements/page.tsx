import PortalCollectionPage from '../../components/PortalCollectionPage';
export default function Announcements() { return <PortalCollectionPage title="Hospital announcements" subtitle="Published public announcements from authorized hospital CMS content." endpoint="/patient/announcements" empty="No published hospital announcements are available." />; }
