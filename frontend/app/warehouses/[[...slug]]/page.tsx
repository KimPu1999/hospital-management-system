import SupplyChainWorkspace from '../../../components/SupplyChainWorkspace';
export default async function WarehousesPage({params}:{params:Promise<{slug?:string[]}>}){return <SupplyChainWorkspace kind="warehouses" slug={(await params).slug}/>}
