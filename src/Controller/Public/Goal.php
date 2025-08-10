<?php
declare(strict_types = 1);

namespace App\Controller\Public;

use App\Entity\Friendship;
use App\Exception\GoalAllowedToViewException;
use App\Repository\FriendshipRepository;
use App\Repository\GoalRepository;
use App\Responder\Public\GoalPostsListResponder;
use App\Responder\Public\GoalResponder;
use App\Service\Goal\GoalPostCommentAllower;
use App\Service\Goal\GoalViewAllower;
use App\Service\ResponseDataCreator\UserResponseCreator;
use App\Service\User\UserSubscriptionDefiner;
use App\Service\User\UserTeamMemberDefiner;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class Goal
{
    public const PAGE_HEADER = 'Цель';
    public const LIMIT_POSTS = 7;

    #[Route(
        path: '/goal/{goalId}',
        name: 'goal',
        methods: ['GET']
    )]
    #[Template('celenator/main/goal.html.twig')]
    public function __invoke(
        int $goalId,
        GoalResponder $goalResponder,
        GoalRepository $goalRepository,
        GoalPostsListResponder $goalPostsListResponder,
        GoalViewAllower $goalViewAllower,
        GoalPostCommentAllower $goalPostCommentAllower,
        UserSubscriptionDefiner $userSubscriptionDefiner,
        UserTeamMemberDefiner $userTeamMemberDefiner,
        CsrfTokenManagerInterface $csrfTokenManager,
        UserResponseCreator $userResponseCreator,
        FriendshipRepository $friendshipRepository,
        ?UserInterface $user,
    ): array {
        $selfUserData = $user !== null ? $userResponseCreator->getUserBaseData($user) : [];
        try {
            $goal = $goalResponder($goalId);

            $userData = $userResponseCreator->getUserBaseDataByUserArray(
                [
                    'id'            => $goal['userId'],
                    'username'      => $goal['username'],
                    'imageUrl'      => $goal['userImageUrl'],
                    'imageSmallUrl' => $goal['userImageSmallUrl'],
                ]
            );

            $isSubscribed                = false;
            $isShowSubscribeProposition  = false;
            $isTeamMember                = false;
            $isShowTeamMemberProposition = false;
            $isOwner                     = false;

            if (!empty($user)) {
                if ($goal['userId'] !== $user->getId()) {
                    $isShowSubscribeProposition  = true;
                    $isSubscribed                = $userSubscriptionDefiner->isUserSubscribedToGoal($user, $goalId);
                    $isShowTeamMemberProposition = true;
                    $isTeamMember                = $userTeamMemberDefiner->isUserTeamMemberOfGoal($user, $goalId);

                    $isShowAddFriendLink = true;
                    /** @var Friendship $friendship */
                    $friendship = $friendshipRepository->findFriendshipBetween($user->getId(), $goal['userId']);
                    if ($friendship !== null && $friendship->getFriendshipStatus() === Friendship::STATUS_ACCEPTED) {
                        $isShowAddFriendLink = false;
                        $isFriend            = true;
                    }
                } else {
                    $isOwner = true;
                }
            }

            $params = [
                'user'         => $user,
                'isSubscribed' => $isSubscribed,
                'isTeamMember' => $isTeamMember,
            ];
            if (!$goalViewAllower->isUserAllowedToViewGoal($goal, $params)) {
                throw new GoalAllowedToViewException('not allowed');
            }

            $isAllowToCommentGoalPosts = $goalPostCommentAllower->isUserAllowedToCommentGoalPost($goal, $params);
            $goalRepository->incrementGoalViews($goalId);

            // TODO: Teхдолг. Переделать на аяксовую подгрузку токена, при потребности кеширования страниц
            $token = $csrfTokenManager->getToken('poat_comment_form')->getValue();

            return [
                'page'                        => self::PAGE_HEADER,
                'header'                      => self::PAGE_HEADER,
                'selfUser'                    => $selfUserData,
                'userData'                    => $userData,
                'column'                      => [],
                'goal'                        => $goal,
                'goalPosts'                   => $goalPostsListResponder(
                    $goalId,
                    ['createdAtDatetime' => $goal['createdAtDatetime']],
                    self::LIMIT_POSTS
                ),
                'isSubscribed'                => $isSubscribed,
                'isShowSubscribeProposition'  => $isShowSubscribeProposition,
                'isTeamMember'                => $isTeamMember,
                'isOwner'                     => $isOwner,
                'isShowTeamMemberProposition' => $isShowTeamMemberProposition,
                'isAllowToCommentGoalPosts'   => $isAllowToCommentGoalPosts,
                'isShowAddFriendLink'         => $isShowAddFriendLink ?? false,
                'isFriend'                    => $isFriend ?? false,
                'token'                       => $token,
            ];
        } catch (\Throwable $exception) {
            return [
                'page'     => self::PAGE_HEADER,
                'header'   => self::PAGE_HEADER,
                'selfUser' => $selfUserData,
                'token'    => '',
                'userData' => [],
                'goal'     => [],
                'error'    => 'error'
            ];
        }
    }
}
