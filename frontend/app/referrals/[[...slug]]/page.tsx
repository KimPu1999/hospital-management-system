import ConnectedCareWorkspace from '../../../components/ConnectedCareWorkspace';
export default async function ReferralsPage({params}:{params:Promise<{slug?:string[]}>}){return <ConnectedCareWorkspace kind="referrals" slug={(await params).slug}/>}
