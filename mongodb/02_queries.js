const database = db.getSiblingDB("glowin_forum_demo");
const seedDataset = "glowin_bab4_demo_v1";
const currentViewerSourceUserId = NumberInt(1002);

const feedPipeline = [
  { $match: { dataset: seedDataset } },
  { $sort: { createdAt: -1, _id: -1 } },
  {
    $lookup: {
      from: "comments",
      let: { postId: "$_id" },
      pipeline: [
        {
          $match: {
            $expr: {
              $and: [
                { $eq: ["$postId", "$$postId"] },
                { $eq: ["$dataset", seedDataset] }
              ]
            }
          }
        },
        { $count: "value" }
      ],
      as: "commentSummary"
    }
  },
  {
    $lookup: {
      from: "likes",
      let: { postId: "$_id" },
      pipeline: [
        {
          $match: {
            $expr: {
              $and: [
                { $eq: ["$postId", "$$postId"] },
                { $eq: ["$dataset", seedDataset] }
              ]
            }
          }
        },
        { $count: "likeCount" }
      ],
      as: "likeSummary"
    }
  },
  {
    $project: {
      _id: { $toString: "$_id" },
      content: 1,
      imageUrl: 1,
      createdAt: 1,
      author: {
        displayName: {
          $cond: [
            { $or: ["$isAnonymous", "$author.isAnonymous"] },
            {
              $cond: [
                { $eq: ["$author.sourceUserId", currentViewerSourceUserId] },
                "Anonim (Anda)",
                "Anonim"
              ]
            },
            { $ifNull: ["$author.displayNameSnapshot", "Pengguna"] }
          ]
        }
      },
      commentCount: {
        $ifNull: [{ $arrayElemAt: ["$commentSummary.value", 0] }, 0]
      },
      likeCount: {
        $ifNull: [{ $arrayElemAt: ["$likeSummary.likeCount", 0] }, 0]
      }
    }
  }
];

print("I-05 - Feed terbaru dengan nama tampilan, isi, gambar, waktu, jumlah like, dan jumlah komentar:");
database.posts.aggregate(feedPipeline).forEach(printjson);

const detailPostSourceId = NumberInt(2001);
const postDetailPipeline = [
  { $match: { dataset: seedDataset, sourcePostId: detailPostSourceId } },
  {
    $lookup: {
      from: "likes",
      let: { postId: "$_id" },
      pipeline: [
        {
          $match: {
            $expr: {
              $and: [
                { $eq: ["$postId", "$$postId"] },
                { $eq: ["$dataset", seedDataset] }
              ]
            }
          }
        },
        { $count: "value" }
      ],
      as: "likeSummary"
    }
  },
  {
    $project: {
      _id: { $toString: "$_id" },
      sourcePostId: 1,
      content: 1,
      imageUrl: 1,
      createdAt: 1,
      author: {
        displayName: {
          $cond: [
            { $or: ["$isAnonymous", "$author.isAnonymous"] },
            {
              $cond: [
                { $eq: ["$author.sourceUserId", currentViewerSourceUserId] },
                "Anonim (Anda)",
                "Anonim"
              ]
            },
            { $ifNull: ["$author.displayNameSnapshot", "Pengguna"] }
          ]
        }
      },
      likeCount: {
        $ifNull: [{ $arrayElemAt: ["$likeSummary.value", 0] }, 0]
      }
    }
  }
];

print(`I-06 - Detail post sumber ${detailPostSourceId} beserta jumlah like:`);
database.posts.aggregate(postDetailPipeline).forEach(printjson);

const detailPost = database.posts.findOne({ dataset: seedDataset, sourcePostId: detailPostSourceId });
if (detailPost) {
  print("I-06 - Seluruh komentar post, diurutkan terbaru:");
  database.comments.aggregate([
    { $match: { dataset: seedDataset, postId: detailPost._id } },
    { $sort: { createdAt: -1, _id: -1 } },
    {
      $project: {
        _id: { $toString: "$_id" },
        content: 1,
        createdAt: 1,
        author: {
          displayName: {
            $cond: [
              {
                $and: [
                  "$author.isAnonymous",
                  { $ne: ["$author.sourceUserId", currentViewerSourceUserId] }
                ]
              },
              "Anonim",
              { $ifNull: ["$author.displayNameSnapshot", "Pengguna"] }
            ]
          }
        }
      }
    }
  ]).forEach(printjson);
} else {
  print("Post sumber tidak ditemukan pada dataset fixture.");
}

function reportListPipeline(status = null) {
  const reportFilter = { dataset: seedDataset };
  if (status) reportFilter.status = status;

  return [
    { $match: reportFilter },
    { $sort: { createdAt: -1, _id: -1 } },
    {
      $project: {
        _id: { $toString: "$_id" },
        sourceReportId: 1,
        reporterName: "$reporter.displayNameSnapshot",
        reportedType: "$reportedTarget.type",
        reportedId: "$reportedTarget.sourceId",
        reportedContent: "$reportedTarget.contentPreview",
        reason: 1,
        status: 1,
        createdAt: 1
      }
    }
  ];
}

print("I-08 - Semua laporan terbaru dengan nama pelapor, target, alasan, status, dan waktu:");
database.reports.aggregate(reportListPipeline()).forEach(printjson);
print("I-08 - Laporan berstatus menunggu, terbaru lebih dahulu:");
database.reports.aggregate(reportListPipeline("menunggu")).forEach(printjson);

const reportStatusPipeline = [
  { $match: { dataset: seedDataset } },
  {
    $group: {
      _id: "$status",
      reportCount: { $sum: 1 }
    }
  },
  { $sort: { _id: 1 } },
  {
    $project: {
      _id: 0,
      status: "$_id",
      reportCount: 1
    }
  }
];

print("I-09 - Jumlah laporan per status:");
const reportCountsByStatus = {};
database.reports.aggregate(reportStatusPipeline).forEach((reportStatus) => {
  reportCountsByStatus[reportStatus.status] = reportStatus.reportCount;
});
["menunggu", "diproses", "selesai"].forEach((status) => {
  printjson({ status, reportCount: reportCountsByStatus[status] || 0 });
});