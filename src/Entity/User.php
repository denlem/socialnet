<?php
declare(strict_types = 1);

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'Уже есть акаунт с таким email')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int    $id       = null;

    #[ORM\Column(type: Types::STRING, length: 50, nullable: false)]
    private ?string $username = null;

    #[ORM\Column(type: Types::STRING, length: 180, nullable: false)]
    private ?string $email    = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column(type: Types::JSON)]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column(type: Types::STRING, nullable: false)]
    private string  $password;

    #[ORM\Column(type: Types::BOOLEAN, nullable: false, options: ['default' => false])]
    private bool    $isVerified    = false;

    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $imageUrl      = null;

    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $imageSmallUrl = null;

    #[ORM\Column(type: Types::INTEGER, nullable: false, options: ['default' => 0])]
    private int     $levelPoints   = 0;

    /**
     * @var Collection<GoalPostComment> $goalPostComments
     */
    #[ORM\OneToMany(targetEntity: GoalPostComment::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $goalPostComments;

    /**
     * @var Collection<GoalFavorite>
     */
    #[ORM\OneToMany(targetEntity: GoalFavorite::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $goalsFavorite;

    /**
     * @var Collection<GoalTeamMember>
     */
    #[ORM\OneToMany(targetEntity: GoalTeamMember::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $goalTeamMembers;

    public function __construct()
    {
        $this->goalPostComments = new ArrayCollection();
        $this->goalsFavorite    = new ArrayCollection();
        $this->goalTeamMembers  = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    public function setVerified(bool $isVerified): static
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function setImageUrl(?string $imageUrl): User
    {
        $this->imageUrl = $imageUrl;

        return $this;
    }

    public function getImageSmallUrl(): ?string
    {
        return $this->imageSmallUrl;
    }

    public function setImageSmallUrl(?string $imageSmallUrl): User
    {
        $this->imageSmallUrl = $imageSmallUrl;

        return $this;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(?string $username): User
    {
        $this->username = $username;

        return $this;
    }

    public function getGoalPostComments(): Collection
    {
        return $this->goalPostComments;
    }

    public function setGoalPostComments(Collection $goalPostComments): User
    {
        $this->goalPostComments = $goalPostComments;

        return $this;
    }

    public function getGoalsFavorite(): Collection
    {
        return $this->goalsFavorite;
    }

    public function setGoalsFavorite(Collection $goalsFavorite): User
    {
        $this->goalsFavorite = $goalsFavorite;

        return $this;
    }

    public function addGoalFavorite(GoalFavorite $goalFavorite): self
    {
        if (!$this->goalsFavorite->contains($goalFavorite)) {
            $this->goalsFavorite->add($goalFavorite);
        }

        return $this;
    }

    public function removeGoalFavorite(GoalFavorite $goalFavorite): self
    {
        if ($this->goalsFavorite->contains($goalFavorite)) {
            $this->goalsFavorite->removeElement($goalFavorite);
        }

        return $this;
    }

    public function getLevelPoints(): int
    {
        return $this->levelPoints;
    }

    public function setLevelPoints(int $levelPoints): User
    {
        $this->levelPoints = $levelPoints;

        return $this;
    }

    public function getGoalTeamMembers(): Collection
    {
        return $this->goalTeamMembers;
    }

    public function setGoalTeamMembers(Collection $goalTeamMembers): User
    {
        $this->goalTeamMembers = $goalTeamMembers;

        return $this;
    }

    public function addGoalTeamMember(GoalTeamMember $goalTeamMember): self
    {
        if (!$this->goalTeamMembers->contains($goalTeamMember)) {
            $this->goalTeamMembers->add($goalTeamMember);
        }

        return $this;
    }

    public function removeGoalTeamMember(GoalTeamMember $goalTeamMember): self
    {
        if ($this->goalTeamMembers->contains($goalTeamMember)) {
            $this->goalTeamMembers->removeElement($goalTeamMember);
        }

        return $this;
    }
}
