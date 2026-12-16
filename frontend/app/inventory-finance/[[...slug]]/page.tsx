import SupplyChainWorkspace from '../../../components/SupplyChainWorkspace';
export default async function InventoryFinancePage({params}:{params:Promise<{slug?:string[]}>}){return <SupplyChainWorkspace kind="inventory-finance" slug={(await params).slug}/>}
