import SupplyChainWorkspace from '../../../components/SupplyChainWorkspace';
export default async function InventoryQualityPage({params}:{params:Promise<{slug?:string[]}>}){return <SupplyChainWorkspace kind="inventory-quality" slug={(await params).slug}/>}
