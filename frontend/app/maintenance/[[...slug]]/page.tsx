import AssetManagementWorkspace from '../../../components/AssetManagementWorkspace';
export default async function Page({params}:{params:Promise<{slug?:string[]}>}){return <AssetManagementWorkspace kind="maintenance" slug={(await params).slug}/>}
