import { WorldframeMark } from '@/components/worldframe-logo';

export default function AppLogo() {
    return (
        <>
            <div className="flex aspect-square size-8 items-center justify-center overflow-hidden rounded-md">
                <WorldframeMark className="size-8" />
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="mb-0.5 truncate leading-tight font-semibold">
                    World<span className="text-[#F15A24]">frame</span>
                </span>
            </div>
        </>
    );
}
