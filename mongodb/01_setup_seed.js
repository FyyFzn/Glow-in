const database = db.getSiblingDB("glowin_forum_demo");
const seedDataset = "glowin_bab4_demo_v1";

const validators = {
  posts: {
    $jsonSchema: {
      bsonType: "object",
      required: ["_id", "dataset", "sourcePostId", "content", "imageUrl", "isAnonymous", "author", "createdAt"],
      properties: {
        _id: { bsonType: "objectId" },
        dataset: { bsonType: "string", minLength: 1 },
        sourcePostId: { bsonType: "int", minimum: 1 },
        content: { bsonType: "string", minLength: 1 },
        imageUrl: { bsonType: ["string", "null"] },
        isAnonymous: { bsonType: "bool" },
        author: {
          bsonType: "object",
          required: ["sourceUserId", "displayNameSnapshot", "isAnonymous"],
          properties: {
            sourceUserId: { bsonType: "int", minimum: 1 },
            displayNameSnapshot: { bsonType: ["string", "null"] },
            isAnonymous: { bsonType: "bool" }
          }
        },
        createdAt: { bsonType: "date" }
      }
    }
  },
  comments: {
    $jsonSchema: {
      bsonType: "object",
      required: ["_id", "dataset", "sourceCommentId", "postId", "author", "content", "createdAt"],
      properties: {
        _id: { bsonType: "objectId" },
        dataset: { bsonType: "string", minLength: 1 },
        sourceCommentId: { bsonType: "int", minimum: 1 },
        postId: { bsonType: "objectId" },
        author: {
          bsonType: "object",
          required: ["sourceUserId", "displayNameSnapshot", "isAnonymous"],
          properties: {
            sourceUserId: { bsonType: "int", minimum: 1 },
            displayNameSnapshot: { bsonType: ["string", "null"] },
            isAnonymous: { bsonType: "bool" }
          }
        },
        content: { bsonType: "string", minLength: 1 },
        createdAt: { bsonType: "date" }
      }
    }
  },
  likes: {
    $jsonSchema: {
      bsonType: "object",
      required: ["_id", "dataset", "postId", "sourceUserId", "createdAt"],
      properties: {
        _id: { bsonType: "objectId" },
        dataset: { bsonType: "string", minLength: 1 },
        postId: { bsonType: "objectId" },
        sourceUserId: { bsonType: "int", minimum: 1 },
        createdAt: { bsonType: "date" }
      }
    }
  },
  reports: {
    $jsonSchema: {
      bsonType: "object",
      required: ["_id", "dataset", "sourceReportId", "reporter", "reportedTarget", "reason", "status", "createdAt"],
      properties: {
        _id: { bsonType: "objectId" },
        dataset: { bsonType: "string", minLength: 1 },
        sourceReportId: { bsonType: "int", minimum: 1 },
        reporter: {
          bsonType: "object",
          required: ["sourceUserId", "displayNameSnapshot"],
          properties: {
            sourceUserId: { bsonType: "int", minimum: 1 },
            displayNameSnapshot: { bsonType: "string", minLength: 1 }
          }
        },
        reportedTarget: {
          bsonType: "object",
          required: ["type", "sourceId", "contentPreview"],
          properties: {
            type: { enum: ["post", "comment"] },
            sourceId: { bsonType: "int", minimum: 1 },
            contentPreview: { bsonType: "string", minLength: 1 }
          }
        },
        reason: { bsonType: "string", minLength: 1 },
        status: { enum: ["menunggu", "diproses", "selesai"] },
        createdAt: { bsonType: "date" }
      }
    }
  }
};

function ensureCollection(name, validator) {
  const collectionExists = database.getCollectionInfos({ name }).length > 0;

  if (!collectionExists) {
    database.createCollection(name, {
      validator,
      validationLevel: "strict",
      validationAction: "error"
    });
    print(`Created collection: ${name}`);
    return;
  }

  database.runCommand({
    collMod: name,
    validator,
    validationLevel: "strict",
    validationAction: "error"
  });
  print(`Updated validator: ${name}`);
}

Object.entries(validators).forEach(([name, validator]) => ensureCollection(name, validator));

database.posts.createIndex(
  { dataset: 1, createdAt: -1, _id: -1 },
  { name: "idx_posts_feed_recent" }
);
database.posts.createIndex(
  { dataset: 1, sourcePostId: 1 },
  { name: "uq_posts_dataset_source_id", unique: true }
);
database.comments.createIndex(
  { dataset: 1, postId: 1, createdAt: -1, _id: -1 },
  { name: "idx_comments_post_recent" }
);
database.likes.createIndex(
  { dataset: 1, postId: 1, sourceUserId: 1 },
  { name: "uq_likes_post_source_user", unique: true }
);
database.reports.createIndex(
  { dataset: 1, createdAt: -1, _id: -1 },
  { name: "idx_reports_recent" }
);
database.reports.createIndex(
  { dataset: 1, status: 1, createdAt: -1, _id: -1 },
  { name: "idx_reports_status" }
);

function upsertSeedDocuments(collectionName, documents) {
  const collection = database.getCollection(collectionName);
  let inserted = 0;
  let updated = 0;

  documents.forEach((document) => {
    const { _id, dataset, ...fields } = document;
    const result = collection.updateOne(
      { _id, dataset },
      {
        $set: fields,
        $setOnInsert: { _id, dataset }
      },
      { upsert: true }
    );

    inserted += result.upsertedCount;
    updated += result.modifiedCount;
  });

  print(`${collectionName}: ${inserted} inserted, ${updated} updated`);
}

const posts = [
  {
    _id: ObjectId("65a000000000000000000001"),
    dataset: seedDataset,
    sourcePostId: NumberInt(2001),
    content: "Akhir-akhir ini saya mencoba memberi ruang untuk beristirahat saat merasa kewalahan.",
    imageUrl: null,
    isAnonymous: false,
    author: {
      sourceUserId: NumberInt(1001),
      displayNameSnapshot: "Alya",
      isAnonymous: false
    },
    createdAt: ISODate("2026-12-15T10:00:00Z")
  },
  {
    _id: ObjectId("65a000000000000000000002"),
    dataset: seedDataset,
    sourcePostId: NumberInt(2002),
    content: "Saya ingin bercerita tanpa menampilkan identitas. Apa cara kecil yang membantu kalian merasa lebih tenang?",
    imageUrl: null,
    isAnonymous: true,
    author: {
      sourceUserId: NumberInt(1002),
      displayNameSnapshot: "Nara",
      isAnonymous: false
    },
    createdAt: ISODate("2026-12-14T08:30:00Z")
  }
];

const comments = [
  {
    _id: ObjectId("65b000000000000000000001"),
    dataset: seedDataset,
    sourceCommentId: NumberInt(3001),
    postId: posts[0]._id,
    author: {
      sourceUserId: NumberInt(1003),
      displayNameSnapshot: "Bima",
      isAnonymous: false
    },
    content: "Mengambil jeda memang bisa membantu. Semoga kamu mendapat waktu istirahat yang cukup.",
    createdAt: ISODate("2026-12-15T10:15:00Z")
  },
  {
    _id: ObjectId("65b000000000000000000002"),
    dataset: seedDataset,
    sourceCommentId: NumberInt(3002),
    postId: posts[0]._id,
    author: {
      sourceUserId: NumberInt(1004),
      displayNameSnapshot: "Citra",
      isAnonymous: true
    },
    content: "Terima kasih sudah berbagi. Saya juga sedang belajar melakukan hal yang sama.",
    createdAt: ISODate("2026-12-15T10:20:00Z")
  },
  {
    _id: ObjectId("65b000000000000000000003"),
    dataset: seedDataset,
    sourceCommentId: NumberInt(3003),
    postId: posts[1]._id,
    author: {
      sourceUserId: NumberInt(1001),
      displayNameSnapshot: "Alya",
      isAnonymous: false
    },
    content: "Berjalan sebentar di tempat yang nyaman kadang membantu saya menenangkan pikiran.",
    createdAt: ISODate("2026-12-14T09:00:00Z")
  }
];

const likes = [
  { _id: ObjectId("65c000000000000000000001"), dataset: seedDataset, postId: posts[0]._id, sourceUserId: NumberInt(1002), createdAt: ISODate("2026-12-15T10:21:00Z") },
  { _id: ObjectId("65c000000000000000000002"), dataset: seedDataset, postId: posts[0]._id, sourceUserId: NumberInt(1003), createdAt: ISODate("2026-12-15T10:22:00Z") },
  { _id: ObjectId("65c000000000000000000003"), dataset: seedDataset, postId: posts[0]._id, sourceUserId: NumberInt(1004), createdAt: ISODate("2026-12-15T10:23:00Z") },
  { _id: ObjectId("65c000000000000000000004"), dataset: seedDataset, postId: posts[1]._id, sourceUserId: NumberInt(1001), createdAt: ISODate("2026-12-14T09:05:00Z") },
  { _id: ObjectId("65c000000000000000000005"), dataset: seedDataset, postId: posts[1]._id, sourceUserId: NumberInt(1003), createdAt: ISODate("2026-12-14T09:10:00Z") }
];

const reports = [
  {
    _id: ObjectId("65d000000000000000000001"),
    dataset: seedDataset,
    sourceReportId: NumberInt(4001),
    reporter: { sourceUserId: NumberInt(1003), displayNameSnapshot: "Bima" },
    reportedTarget: {
      type: "post",
      sourceId: NumberInt(2001),
      contentPreview: "Akhir-akhir ini saya mencoba memberi ruang untuk beristirahat saat merasa kewalahan."
    },
    reason: "Contoh sintetis: isi perlu ditinjau moderator.",
    status: "menunggu",
    createdAt: ISODate("2026-12-15T11:00:00Z")
  },
  {
    _id: ObjectId("65d000000000000000000002"),
    dataset: seedDataset,
    sourceReportId: NumberInt(4002),
    reporter: { sourceUserId: NumberInt(1001), displayNameSnapshot: "Alya" },
    reportedTarget: {
      type: "comment",
      sourceId: NumberInt(3001),
      contentPreview: "Mengambil jeda memang bisa membantu. Semoga kamu mendapat waktu istirahat yang cukup."
    },
    reason: "Contoh sintetis: komentar dilaporkan untuk peninjauan.",
    status: "diproses",
    createdAt: ISODate("2026-12-15T11:10:00Z")
  },
  {
    _id: ObjectId("65d000000000000000000003"),
    dataset: seedDataset,
    sourceReportId: NumberInt(4003),
    reporter: { sourceUserId: NumberInt(1004), displayNameSnapshot: "Citra" },
    reportedTarget: {
      type: "comment",
      sourceId: NumberInt(3003),
      contentPreview: "Berjalan sebentar di tempat yang nyaman kadang membantu saya menenangkan pikiran."
    },
    reason: "Contoh sintetis: komentar ditangani moderator.",
    status: "selesai",
    createdAt: ISODate("2026-12-15T11:20:00Z")
  }
];

upsertSeedDocuments("posts", posts);
upsertSeedDocuments("comments", comments);
upsertSeedDocuments("likes", likes);
upsertSeedDocuments("reports", reports);

print(`Seed completed in database: ${database.getName()}`);
print("Only documents marked with this dataset are upserted; no collections or unrelated records are deleted.");