import RevenueCycleWorkspace from '../../../components/RevenueCycleWorkspace';
export default async function CorporatePage({params}:{params:Promise<{slug?:string[]}>}){return <RevenueCycleWorkspace kind="corporate" slug={(await params).slug}/>}
