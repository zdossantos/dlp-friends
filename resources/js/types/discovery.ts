import type { AvatarOption, DisneylandPass, VisitFrequency } from './auth';

export type DiscoveryProfile = {
    userId: number;
    profileId: number;
    displayName: string;
    isAdmin: boolean;
    disneylandPass: DisneylandPass | null;
    isCastMember: boolean;
    avatar: AvatarOption;
    age: number;
    bio: string | null;
    visitFrequency: VisitFrequency | null;
    commonInterestCount: number;
    commonInterests: string[];
    interests: Array<{
        name: string;
        isCommon: boolean;
    }>;
    frequencyBonus: boolean;
    score: number;
};

export type DiscoveryCardProfile = Omit<
    DiscoveryProfile,
    'userId' | 'profileId' | 'score' | 'avatar'
> & {
    avatar: Omit<AvatarOption, 'id'>;
};

export type SwipeDecision = 'like' | 'pass';

export type MemberIdentity = {
    id: number;
    displayName: string;
    avatar: AvatarOption;
};

export type DiscoveryMatch = {
    id: number;
    conversationId: number;
    member: MemberIdentity;
};

export type DiscoveryPreferences = {
    min_age: number;
    max_age: number;
    min_common_interests: number;
    cast_members_only: boolean;
};
